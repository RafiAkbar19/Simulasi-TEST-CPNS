<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use JsonException;

class QuestionImportService
{
    /**
     * Import questions from a JSON file path.
     *
     * @return array{imported: int, created: int, updated: int}
     */
    public function importFromJsonFile(string $filePath): array
    {
        if (! File::exists($filePath)) {
            throw new InvalidArgumentException("File JSON tidak ditemukan: {$filePath}");
        }

        try {
            $decoded = json_decode(File::get($filePath), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException("Format JSON tidak valid pada {$filePath}: {$e->getMessage()}", 0, $e);
        }

        if (! is_array($decoded)) {
            throw new InvalidArgumentException("Isi JSON harus berupa array daftar soal: {$filePath}");
        }

        // Allow wrapped payloads like {"questions": [...]} as well as top-level arrays.
        $items = array_is_list($decoded) ? $decoded : ($decoded['questions'] ?? null);
        if (! is_array($items)) {
            throw new InvalidArgumentException("Struktur JSON harus berupa array soal atau objek dengan key 'questions'.");
        }

        return $this->importArray($items);
    }

    /**
     * Validate and upsert an array of question payloads via updateOrCreate by unique `code`.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{imported: int, created: int, updated: int}
     */
    public function importArray(array $items): array
    {
        $validatedItems = [];

        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException("Item soal pada indeks {$index} harus berupa objek.");
            }

            $validatedItems[] = $this->validateItem($item, $index);
        }

        return DB::transaction(function () use ($validatedItems): array {
            $created = 0;
            $updated = 0;

            foreach ($validatedItems as $data) {
                $question = Question::updateOrCreate(
                    ['code' => $data['code']],
                    [
                        'exam_type' => $data['exam_type'],
                        'category' => $data['category'],
                        'subtopic' => $data['subtopic'],
                        'difficulty' => $data['difficulty'],
                        'question_text' => $data['question_text'],
                        'options' => $data['options'],
                        'answer_key' => $data['answer_key'],
                        'option_scores' => $data['option_scores'],
                        'rationale' => $data['rationale'],
                        'solving_steps' => $data['solving_steps'],
                    ]
                );

                if ($question->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }
            }

            return [
                'imported' => count($validatedItems),
                'created' => $created,
                'updated' => $updated,
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function validateItem(array $item, int $index): array
    {
        $validator = Validator::make($item, [
            'code' => ['required', 'string', 'max:50'],
            'exam_type' => ['required', 'in:SKD,SKB'],
            'category' => ['required', 'in:TWK,TIU,TKP,SKB_PLP'],
            'subtopic' => ['required', 'string', 'max:120'],
            'difficulty' => ['required', 'in:medium,hots'],
            'question_text' => ['required', 'string'],
            'options' => ['required', 'array'],
            'options.A' => ['required', 'string'],
            'options.B' => ['required', 'string'],
            'options.C' => ['required', 'string'],
            'options.D' => ['required', 'string'],
            'options.E' => ['required', 'string'],
            'answer_key' => ['nullable', 'in:A,B,C,D,E'],
            'option_scores' => ['nullable', 'array'],
            'rationale' => ['required', 'string'],
            'solving_steps' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            $code = $item['code'] ?? "#{$index}";
            throw new InvalidArgumentException("Validasi soal {$code} gagal: ".$validator->errors()->first());
        }

        $category = $item['category'];

        if ($category === Question::CATEGORY_TKP) {
            $scores = $item['option_scores'] ?? null;
            if (! is_array($scores)) {
                throw new InvalidArgumentException("Soal TKP {$item['code']} wajib memiliki option_scores A-E.");
            }
            foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
                $val = $scores[$opt] ?? null;
                if (! is_int($val) || $val < 1 || $val > 5) {
                    throw new InvalidArgumentException("Soal TKP {$item['code']} opsi {$opt} harus memiliki skor integer 1-5.");
                }
            }
        } else {
            if (empty($item['answer_key'])) {
                throw new InvalidArgumentException("Soal {$item['code']} ({$category}) wajib memiliki answer_key A-E.");
            }
        }

        if ($category === Question::CATEGORY_TIU) {
            if (empty($item['solving_steps']) || ! is_array($item['solving_steps'])) {
                throw new InvalidArgumentException("Soal TIU {$item['code']} wajib memiliki array solving_steps.");
            }
        }

        $normalizedOptions = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
            $normalizedOptions[$opt] = (string) $item['options'][$opt];
        }

        return [
            'code' => trim((string) $item['code']),
            'exam_type' => $item['exam_type'],
            'category' => $category,
            'subtopic' => trim((string) $item['subtopic']),
            'difficulty' => $item['difficulty'],
            'question_text' => trim((string) $item['question_text']),
            'options' => $normalizedOptions,
            'answer_key' => $category === Question::CATEGORY_TKP ? null : $item['answer_key'],
            'option_scores' => $category === Question::CATEGORY_TKP ? [
                'A' => (int) $item['option_scores']['A'],
                'B' => (int) $item['option_scores']['B'],
                'C' => (int) $item['option_scores']['C'],
                'D' => (int) $item['option_scores']['D'],
                'E' => (int) $item['option_scores']['E'],
            ] : null,
            'rationale' => trim((string) $item['rationale']),
            'solving_steps' => ! empty($item['solving_steps']) ? array_values(array_map('strval', $item['solving_steps'])) : null,
        ];
    }
}
