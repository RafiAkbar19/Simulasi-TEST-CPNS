<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamAttemptQuestion;
use App\Models\Question;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ExamGeneratorService
{
    /**
     * Standard exam schemas and proportional practice defaults.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function modeDefinitions(): array
    {
        return [
            ExamAttempt::TYPE_SKD => [
                'label' => 'Simulasi SKD (CAT BKN)',
                'description' => '110 Soal (TWK 30, TIU 35, TKP 45) dengan durasi 100 menit sesuai ambang batas CPNS.',
                'duration_seconds' => 100 * 60,
                'quotas' => [
                    Question::CATEGORY_TWK => 30,
                    Question::CATEGORY_TIU => 35,
                    Question::CATEGORY_TKP => 45,
                ],
                'is_practice' => false,
            ],
            ExamAttempt::TYPE_SKB => [
                'label' => 'Simulasi SKB PLP Ahli Pertama',
                'description' => '100 Soal kompetensi teknis laboratorium komputer/TI & tata kelola Kemendiktisaintek (90 menit).',
                'duration_seconds' => 90 * 60,
                'quotas' => [
                    Question::CATEGORY_SKB_PLP => 100,
                ],
                'is_practice' => false,
            ],
            ExamAttempt::TYPE_PRACTICE_TWK => [
                'label' => 'Latihan Fokus TWK',
                'description' => 'Latihan terfokus Tes Wawasan Kebangsaan dengan durasi proporsional.',
                'category' => Question::CATEGORY_TWK,
                'default_count' => 15,
                'seconds_per_question' => 6000 / 110,
                'is_practice' => true,
            ],
            ExamAttempt::TYPE_PRACTICE_TIU => [
                'label' => 'Latihan Fokus TIU',
                'description' => 'Latihan terfokus Tes Intelegensia Umum lengkap dengan langkah penyelesaian.',
                'category' => Question::CATEGORY_TIU,
                'default_count' => 15,
                'seconds_per_question' => 6000 / 110,
                'is_practice' => true,
            ],
            ExamAttempt::TYPE_PRACTICE_TKP => [
                'label' => 'Latihan Fokus TKP',
                'description' => 'Latihan terfokus Tes Karakteristik Pribadi berbobot skor 1–5.',
                'category' => Question::CATEGORY_TKP,
                'default_count' => 15,
                'seconds_per_question' => 6000 / 110,
                'is_practice' => true,
            ],
            ExamAttempt::TYPE_PRACTICE_SKB => [
                'label' => 'Latihan Fokus SKB PLP',
                'description' => 'Latihan terfokus kompetensi teknis PLP Ahli Pertama Polnes/Kemendiktisaintek.',
                'category' => Question::CATEGORY_SKB_PLP,
                'default_count' => 20,
                'seconds_per_question' => 5400 / 100,
                'is_practice' => true,
            ],
        ];
    }

    public function generateAttempt(string $examType, ?int $practiceQuestionCount = null): ExamAttempt
    {
        $definitions = self::modeDefinitions();

        if (! isset($definitions[$examType])) {
            throw new InvalidArgumentException("Mode ujian tidak dikenali: {$examType}");
        }

        $config = $definitions[$examType];

        if ($config['is_practice']) {
            $availableCount = Question::where('category', $config['category'])->count();
            if ($availableCount === 0) {
                throw new RuntimeException("Bank soal untuk kategori {$config['category']} masih kosong.");
            }

            $count = $practiceQuestionCount ?? $config['default_count'];
            $count = max(5, min($count, $availableCount));
            $quotas = [$config['category'] => $count];
            $durationSeconds = max(60, (int) round($count * $config['seconds_per_question']));
        } else {
            $quotas = $config['quotas'];
            $durationSeconds = (int) $config['duration_seconds'];
        }

        return DB::transaction(function () use ($examType, $quotas, $durationSeconds): ExamAttempt {
            $selectedQuestions = collect();

            foreach ($quotas as $category => $quota) {
                $picked = $this->selectQuestionsForCategory($category, $quota);
                $selectedQuestions = $selectedQuestions->concat($picked);
            }

            if ($selectedQuestions->isEmpty()) {
                throw new RuntimeException('Bank soal masih kosong. Jalankan seeder atau impor soal terlebih dahulu.');
            }

            $attempt = ExamAttempt::create([
                'exam_type' => $examType,
                'status' => ExamAttempt::STATUS_IN_PROGRESS,
                'started_at' => now(),
                'duration_seconds' => $durationSeconds,
                'score_twk' => 0,
                'score_tiu' => 0,
                'score_tkp' => 0,
                'score_skb' => 0,
                'total_score' => 0,
                'is_passed' => null,
            ]);

            $now = now();
            $rows = [];
            foreach ($selectedQuestions->values() as $index => $question) {
                $rows[] = [
                    'exam_attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                    'question_order' => $index + 1,
                    'selected_option' => null,
                    'is_unsure' => false,
                    'earned_score' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            ExamAttemptQuestion::insert($rows);

            return $attempt->load('attemptQuestions.question');
        });
    }

    /**
     * Select questions for a category prioritizing unseen questions first,
     * then falling back to the oldest-worked questions if unseen stock is insufficient.
     *
     * @return Collection<int, Question>
     */
    public function selectQuestionsForCategory(string $category, int $quota): Collection
    {
        $seenQuestionIds = ExamAttemptQuestion::query()
            ->join('questions', 'exam_attempt_questions.question_id', '=', 'questions.id')
            ->where('questions.category', $category)
            ->distinct()
            ->pluck('exam_attempt_questions.question_id');

        $selected = Question::query()
            ->where('category', $category)
            ->whereNotIn('id', $seenQuestionIds)
            ->inRandomOrder()
            ->limit($quota)
            ->get();

        if ($selected->count() < $quota) {
            $needed = $quota - $selected->count();
            $alreadySelectedIds = $selected->pluck('id');

            $oldestSeenIds = ExamAttemptQuestion::query()
                ->join('questions', 'exam_attempt_questions.question_id', '=', 'questions.id')
                ->where('questions.category', $category)
                ->whereNotIn('questions.id', $alreadySelectedIds)
                ->groupBy('exam_attempt_questions.question_id')
                ->orderByRaw('MAX(exam_attempt_questions.created_at) ASC, MAX(exam_attempt_questions.id) ASC')
                ->limit($needed)
                ->pluck('exam_attempt_questions.question_id');

            if ($oldestSeenIds->isNotEmpty()) {
                $recycledById = Question::query()
                    ->whereIn('id', $oldestSeenIds)
                    ->get()
                    ->keyBy('id');

                foreach ($oldestSeenIds as $id) {
                    if ($recycledById->has($id)) {
                        $selected->push($recycledById->get($id));
                    }
                }
            }
        }

        return $selected->values();
    }
}
