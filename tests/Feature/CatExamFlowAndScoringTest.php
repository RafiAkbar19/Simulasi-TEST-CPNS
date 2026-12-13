<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\Question;
use App\Services\ExamGeneratorService;
use App\Services\ExamScoringService;
use Database\Seeders\QuestionBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatExamFlowAndScoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_cat_exam_autosave_and_submission_flow(): void
    {
        $this->seed(QuestionBankSeeder::class);

        $this->get(route('dashboard'))->assertOk()->assertSee('Simulasi SKD Lengkap');

        $response = $this->post(route('exams.store'), [
            'exam_type' => ExamAttempt::TYPE_SKD,
        ]);

        $attempt = ExamAttempt::firstOrFail();
        $response->assertRedirect(route('exams.show', $attempt));

        // Exam screen must NOT leak answer_key or solving_steps during in_progress
        $takeResponse = $this->get(route('exams.show', $attempt));
        $takeResponse->assertOk();
        $takeResponse->assertDontSee('Alasan Jawaban Benar');

        // Auto-save an answer + mark unsure via PATCH
        $firstAq = $attempt->attemptQuestions()->orderBy('question_order')->firstOrFail();
        $this->patchJson(route('exams.answer', $attempt), [
            'attempt_question_id' => $firstAq->id,
            'selected_option' => $firstAq->question->answer_key ?? 'A',
            'is_unsure' => true,
        ])->assertOk()->assertJson([
            'ok' => true,
            'is_unsure' => true,
        ]);

        $this->assertDatabaseHas('exam_attempt_questions', [
            'id' => $firstAq->id,
            'selected_option' => $firstAq->question->answer_key ?? 'A',
            'is_unsure' => 1,
        ]);

        // Submit the exam
        $this->post(route('exams.submit', $attempt))
            ->assertRedirect(route('exams.review', $attempt));

        $attempt->refresh();
        $this->assertTrue($attempt->isSubmitted());

        // Review page shows rationale and TIU solving steps
        $reviewResponse = $this->get(route('exams.review', $attempt));
        $reviewResponse->assertOk()
            ->assertSee('Alasan Jawaban Benar')
            ->assertSee('Cara Menjawab Sistematis (Langkah Penyelesaian TIU)');
    }

    public function test_scoring_engine_applies_passing_grades_and_tkp_weights_accurately(): void
    {
        $this->seed(QuestionBankSeeder::class);
        $generator = app(ExamGeneratorService::class);
        $scoring = app(ExamScoringService::class);

        // Case 1: Answer everything with optimal keys -> must pass SKD
        $passingAttempt = $generator->generateAttempt(ExamAttempt::TYPE_SKD);
        foreach ($passingAttempt->attemptQuestions as $aq) {
            $q = $aq->question;
            $aq->update(['selected_option' => $q->bestOptionKey()]);
        }
        $passingAttempt = $scoring->scoreAndSubmit($passingAttempt);

        $this->assertSame(150, $passingAttempt->score_twk);
        $this->assertSame(175, $passingAttempt->score_tiu);
        $this->assertSame(225, $passingAttempt->score_tkp);
        $this->assertSame(0, $passingAttempt->score_skb);
        $this->assertSame(550, $passingAttempt->total_score);
        $this->assertTrue($passingAttempt->is_passed);

        // Case 2: TWK passes (65), TIU passes (80), TKP falls 1 point short (165) -> must fail SKD
        $failingAttempt = $generator->generateAttempt(ExamAttempt::TYPE_SKD);
        $twkCount = 0;
        $tiuCount = 0;
        $tkpScore = 0;

        foreach ($failingAttempt->attemptQuestions as $aq) {
            $q = $aq->question;
            if ($q->category === Question::CATEGORY_TWK) {
                $twkCount++;
                // 13 correct * 5 = 65
                $aq->update(['selected_option' => $twkCount <= 13 ? $q->answer_key : null]);
            } elseif ($q->category === Question::CATEGORY_TIU) {
                $tiuCount++;
                // 16 correct * 5 = 80
                $aq->update(['selected_option' => $tiuCount <= 16 ? $q->answer_key : null]);
            } elseif ($q->category === Question::CATEGORY_TKP) {
                // Pick options summing to 165 (e.g. 33 questions * 5 = 165, rest unanswered)
                if ($tkpScore < 165) {
                    $aq->update(['selected_option' => $q->bestOptionKey()]);
                    $tkpScore += 5;
                }
            }
        }

        $failingAttempt = $scoring->scoreAndSubmit($failingAttempt);
        $this->assertSame(65, $failingAttempt->score_twk);
        $this->assertSame(80, $failingAttempt->score_tiu);
        $this->assertSame(165, $failingAttempt->score_tkp);
        $this->assertFalse($failingAttempt->is_passed);
    }

    public function test_skb_scoring_and_server_side_deadline_auto_submit(): void
    {
        $this->seed(QuestionBankSeeder::class);
        $generator = app(ExamGeneratorService::class);

        $skbAttempt = $generator->generateAttempt(ExamAttempt::TYPE_SKB);

        // Simulate expired start time on server
        $skbAttempt->update([
            'started_at' => now()->subMinutes(95),
        ]);

        $firstAq = $skbAttempt->attemptQuestions()->firstOrFail();

        // Attempting to save an answer after server deadline must auto-submit and return 409
        $this->patchJson(route('exams.answer', $skbAttempt), [
            'attempt_question_id' => $firstAq->id,
            'selected_option' => 'A',
            'is_unsure' => false,
        ])->assertStatus(409)->assertJson([
            'expired' => true,
        ]);

        $skbAttempt->refresh();
        $this->assertTrue($skbAttempt->isSubmitted());
        $this->assertNull($skbAttempt->is_passed);
        $this->assertSame(0, $skbAttempt->total_score);

        // Visiting /exams/{id} after expiration redirects directly to review
        $this->get(route('exams.show', $skbAttempt))
            ->assertRedirect(route('exams.review', $skbAttempt));
    }

    public function test_sqlite_foreign_key_constraints_cascade_deletes(): void
    {
        $this->seed(QuestionBankSeeder::class);
        $generator = app(ExamGeneratorService::class);

        $fkStatus = DB::selectOne('PRAGMA foreign_keys');
        $this->assertSame(1, (int) ($fkStatus->foreign_keys ?? 0));

        $attempt = $generator->generateAttempt(ExamAttempt::TYPE_PRACTICE_TWK, 10);
        $this->assertDatabaseCount('exam_attempt_questions', 10);

        $attempt->delete();
        $this->assertDatabaseCount('exam_attempt_questions', 0);
    }

    public function test_practice_mode_proportional_duration_and_review_filters(): void
    {
        $this->seed(QuestionBankSeeder::class);

        // Start a 10-question TIU practice session
        $this->post(route('exams.store'), [
            'exam_type' => ExamAttempt::TYPE_PRACTICE_TIU,
            'question_count' => 10,
        ])->assertRedirect();

        $attempt = ExamAttempt::latest('id')->firstOrFail();
        $this->assertSame(10, $attempt->attemptQuestions()->count());
        // 10 * (6000 / 110) = 545.45 -> 545 seconds
        $this->assertSame(545, $attempt->duration_seconds);

        $firstAq = $attempt->attemptQuestions()->firstOrFail();
        $this->patchJson(route('exams.answer', $attempt), [
            'attempt_question_id' => $firstAq->id,
            'selected_option' => $firstAq->question->answer_key,
            'is_unsure' => true,
        ])->assertOk();

        $this->post(route('exams.submit', $attempt))->assertRedirect(route('exams.review', $attempt));

        $this->get(route('exams.review', ['attempt' => $attempt, 'filter' => 'unsure', 'category' => 'TIU']))
            ->assertOk()
            ->assertSee('Ragu-ragu (1)')
            ->assertSee('Salah / Skor Tidak Maksimal (9)')
            ->assertSee('Cara Menjawab Sistematis (Langkah Penyelesaian TIU)');
    }
}
