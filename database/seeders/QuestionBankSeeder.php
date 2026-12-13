<?php

namespace Database\Seeders;

use App\Services\QuestionImportService;
use Illuminate\Database\Seeder;

class QuestionBankSeeder extends Seeder
{
    public function run(QuestionImportService $importService): void
    {
        $files = [
            database_path('data/questions_twk.json'),
            database_path('data/questions_tiu.json'),
            database_path('data/questions_tkp.json'),
            database_path('data/questions_skb_plp.json'),
        ];

        foreach ($files as $file) {
            if (file_exists($file)) {
                $result = $importService->importFromJsonFile($file);
                $this->command?->info(sprintf(
                    'Seeded %s: %d soal (%d baru, %d diperbarui).',
                    basename($file),
                    $result['imported'],
                    $result['created'],
                    $result['updated']
                ));
            }
        }
    }
}
