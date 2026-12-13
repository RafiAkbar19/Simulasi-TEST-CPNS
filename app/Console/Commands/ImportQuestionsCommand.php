<?php

namespace App\Console\Commands;

use App\Services\QuestionImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportQuestionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'questions:import {path : Path ke file JSON bank soal (absolut atau relatif dari root proyek)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Impor batch soal CPNS (TWK, TIU, TKP, SKB_PLP) dari file JSON menggunakan updateOrCreate berbasis code.';

    public function handle(QuestionImportService $importService): int
    {
        $rawPath = (string) $this->argument('path');
        $resolvedPath = file_exists($rawPath) ? $rawPath : base_path($rawPath);

        try {
            $result = $importService->importFromJsonFile($resolvedPath);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Impor selesai: {$result['imported']} soal diproses ({$result['created']} baru, {$result['updated']} diperbarui).");

        return self::SUCCESS;
    }
}
