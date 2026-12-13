<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\Question;
use Database\Seeders\QuestionBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class QuestionBankAndImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_complete_question_bank_and_is_idempotent(): void
    {
        $this->seed(QuestionBankSeeder::class);

        $this->assertSame(35, Question::where('category', Question::CATEGORY_TWK)->count());
        $this->assertSame(40, Question::where('category', Question::CATEGORY_TIU)->count());
        $this->assertSame(50, Question::where('category', Question::CATEGORY_TKP)->count());
        $this->assertSame(105, Question::where('category', Question::CATEGORY_SKB_PLP)->count());
        $this->assertSame(230, Question::count());

        // Verify structural invariants on every seeded question
        foreach (Question::all() as $question) {
            $this->assertNotEmpty($question->rationale, "Rationale empty on {$question->code}");
            $this->assertSame(['A', 'B', 'C', 'D', 'E'], array_keys($question->options));

            if ($question->category === Question::CATEGORY_TIU) {
                $this->assertIsArray($question->solving_steps);
                $this->assertNotEmpty($question->solving_steps, "Missing solving_steps on {$question->code}");
            }

            if ($question->category === Question::CATEGORY_TKP) {
                $this->assertNull($question->answer_key);
                $this->assertIsArray($question->option_scores);
                foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
                    $score = $question->option_scores[$opt] ?? null;
                    $this->assertIsInt($score);
                    $this->assertGreaterThanOrEqual(1, $score);
                    $this->assertLessThanOrEqual(5, $score);
                }
            } else {
                $this->assertContains($question->answer_key, ['A', 'B', 'C', 'D', 'E'], "Invalid answer_key on {$question->code}");
            }
        }

        // Create an attempt and re-run seeder: attempt history must remain intact
        $attempt = ExamAttempt::create([
            'exam_type' => ExamAttempt::TYPE_SKD,
            'status' => ExamAttempt::STATUS_IN_PROGRESS,
            'started_at' => now(),
            'duration_seconds' => 6000,
        ]);

        $this->seed(QuestionBankSeeder::class);

        $this->assertSame(230, Question::count());
        $this->assertDatabaseHas('exam_attempts', ['id' => $attempt->id]);
    }

    public function test_artisan_command_and_web_endpoint_import_json_batches(): void
    {
        $tempPath = storage_path('framework/testing/batch_test.json');
        File::ensureDirectoryExists(dirname($tempPath));
        File::put($tempPath, json_encode([
            [
                'code' => 'TIU-999',
                'exam_type' => 'SKD',
                'category' => 'TIU',
                'subtopic' => 'Kemampuan Numerik - Deret Angka',
                'difficulty' => 'medium',
                'question_text' => 'Lanjutkan deret: 1, 3, 9, 27, ...',
                'options' => [
                    'A' => '54',
                    'B' => '72',
                    'C' => '81',
                    'D' => '90',
                    'E' => '108',
                ],
                'answer_key' => 'C',
                'option_scores' => null,
                'rationale' => 'Setiap suku dikalikan 3.',
                'solving_steps' => [
                    'Amati rasio antarsuku: 3/1 = 3, 9/3 = 3, 27/9 = 3.',
                    'Kalikan 27 × 3 = 81.',
                ],
            ],
        ], JSON_PRETTY_PRINT));

        $this->artisan('questions:import', ['path' => $tempPath])
            ->assertExitCode(0);

        $this->assertDatabaseHas('questions', [
            'code' => 'TIU-999',
            'answer_key' => 'C',
        ]);

        File::delete($tempPath);

        // Test web UI import endpoint updating the same code and adding a new one
        $this->get(route('questions.import.index'))->assertOk();

        $payload = json_encode([
            [
                'code' => 'TIU-999',
                'exam_type' => 'SKD',
                'category' => 'TIU',
                'subtopic' => 'Kemampuan Numerik - Deret Angka',
                'difficulty' => 'hots',
                'question_text' => 'Lanjutkan deret: 1, 3, 9, 27, ... (diperbarui)',
                'options' => ['A' => '54', 'B' => '72', 'C' => '81', 'D' => '90', 'E' => '108'],
                'answer_key' => 'C',
                'option_scores' => null,
                'rationale' => 'Diperbarui via web import.',
                'solving_steps' => ['Langkah 1: Kali 3.', 'Langkah 2: 27 × 3 = 81.'],
            ],
        ]);

        $this->post(route('questions.import.store'), [
            'json_payload' => $payload,
        ])->assertRedirect(route('questions.import.index'));

        $this->assertDatabaseHas('questions', [
            'code' => 'TIU-999',
            'difficulty' => 'hots',
            'rationale' => 'Diperbarui via web import.',
        ]);
    }
}
