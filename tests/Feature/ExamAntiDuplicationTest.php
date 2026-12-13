<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\ExamAttemptQuestion;
use App\Models\Question;
use App\Services\ExamGeneratorService;
use Database\Seeders\QuestionBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamAntiDuplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_skd_and_skb_generate_exact_quotas_and_durations(): void
    {
        $this->seed(QuestionBankSeeder::class);
        $generator = app(ExamGeneratorService::class);

        $skdAttempt = $generator->generateAttempt(ExamAttempt::TYPE_SKD);
        $this->assertSame(6000, $skdAttempt->duration_seconds);
        $this->assertSame(110, $skdAttempt->attemptQuestions->count());
        $this->assertSame(30, $skdAttempt->attemptQuestions->filter(fn ($aq) => $aq->question->category === 'TWK')->count());
        $this->assertSame(35, $skdAttempt->attemptQuestions->filter(fn ($aq) => $aq->question->category === 'TIU')->count());
        $this->assertSame(45, $skdAttempt->attemptQuestions->filter(fn ($aq) => $aq->question->category === 'TKP')->count());

        $skbAttempt = $generator->generateAttempt(ExamAttempt::TYPE_SKB);
        $this->assertSame(5400, $skbAttempt->duration_seconds);
        $this->assertSame(100, $skbAttempt->attemptQuestions->count());
        $this->assertSame(100, $skbAttempt->attemptQuestions->filter(fn ($aq) => $aq->question->category === 'SKB_PLP')->count());
    }

    public function test_new_sessions_prioritize_unseen_questions_without_duplication(): void
    {
        $this->seed(QuestionBankSeeder::class);
        $generator = app(ExamGeneratorService::class);

        // Two consecutive 15-question TIU practice sessions out of 40 available -> zero overlap!
        $session1 = $generator->generateAttempt(ExamAttempt::TYPE_PRACTICE_TIU, 15);
        $session2 = $generator->generateAttempt(ExamAttempt::TYPE_PRACTICE_TIU, 15);

        $ids1 = $session1->attemptQuestions->pluck('question_id');
        $ids2 = $session2->attemptQuestions->pluck('question_id');

        $this->assertCount(15, $ids1->unique());
        $this->assertCount(15, $ids2->unique());
        $this->assertCount(0, $ids1->intersect($ids2));
    }

    public function test_skd_second_session_exhausts_all_remaining_unseen_questions_first(): void
    {
        $this->seed(QuestionBankSeeder::class);
        $generator = app(ExamGeneratorService::class);

        // 35 TWK total: session 1 takes 30, leaving 5 unseen
        $skd1 = $generator->generateAttempt(ExamAttempt::TYPE_SKD);
        $twkSeen1 = $skd1->attemptQuestions
            ->filter(fn ($aq) => $aq->question->category === 'TWK')
            ->pluck('question_id');

        $allTwkIds = Question::where('category', 'TWK')->pluck('id');
        $expectedUnseenTwk = $allTwkIds->diff($twkSeen1)->values();
        $this->assertCount(5, $expectedUnseenTwk);

        // Session 2 must include all 5 unseen TWK questions + 25 oldest seen = 30 unique TWK questions
        $skd2 = $generator->generateAttempt(ExamAttempt::TYPE_SKD);
        $twkSession2 = $skd2->attemptQuestions
            ->filter(fn ($aq) => $aq->question->category === 'TWK')
            ->pluck('question_id');

        $this->assertCount(30, $twkSession2->unique());
        $this->assertCount(5, $expectedUnseenTwk->intersect($twkSession2));
    }

    public function test_fallback_picks_oldest_worked_questions_first(): void
    {
        // Create 4 TWK questions manually
        $questions = [];
        for ($i = 1; $i <= 4; $i++) {
            $questions[$i] = Question::create([
                'code' => "TWK-T0{$i}",
                'exam_type' => 'SKD',
                'category' => 'TWK',
                'subtopic' => 'Nasionalisme',
                'difficulty' => 'medium',
                'question_text' => "Soal {$i}",
                'options' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => '5'],
                'answer_key' => 'A',
                'option_scores' => null,
                'rationale' => 'Alasan',
                'solving_steps' => null,
            ]);
        }

        // Q1 & Q2 worked earlier (10:00), Q3 worked more recently (12:00), Q4 unseen!
        $oldAttempt = ExamAttempt::create([
            'exam_type' => ExamAttempt::TYPE_PRACTICE_TWK,
            'status' => ExamAttempt::STATUS_SUBMITTED,
            'started_at' => now()->subHours(5),
            'finished_at' => now()->subHours(4),
            'duration_seconds' => 600,
        ]);
        ExamAttemptQuestion::create([
            'exam_attempt_id' => $oldAttempt->id,
            'question_id' => $questions[1]->id,
            'question_order' => 1,
            'created_at' => now()->subHours(5),
            'updated_at' => now()->subHours(5),
        ]);
        ExamAttemptQuestion::create([
            'exam_attempt_id' => $oldAttempt->id,
            'question_id' => $questions[2]->id,
            'question_order' => 2,
            'created_at' => now()->subHours(5),
            'updated_at' => now()->subHours(5),
        ]);

        $recentAttempt = ExamAttempt::create([
            'exam_type' => ExamAttempt::TYPE_PRACTICE_TWK,
            'status' => ExamAttempt::STATUS_SUBMITTED,
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(30),
            'duration_seconds' => 600,
        ]);
        ExamAttemptQuestion::create([
            'exam_attempt_id' => $recentAttempt->id,
            'question_id' => $questions[3]->id,
            'question_order' => 1,
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        $generator = app(ExamGeneratorService::class);
        $pickedIds = $generator->selectQuestionsForCategory('TWK', 3)->pluck('id')->all();

        // Must pick Q4 (unseen) first, then Q1 and Q2 (oldest worked), NOT Q3 (most recently worked).
        $this->assertSame([$questions[4]->id, $questions[1]->id, $questions[2]->id], $pickedIds);
    }
}
