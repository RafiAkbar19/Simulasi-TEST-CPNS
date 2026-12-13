<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Services\QuestionImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use JsonException;
use Throwable;

class QuestionImportController extends Controller
{
    public function index(): View
    {
        $subtopicBreakdown = Question::query()
            ->selectRaw('category, subtopic, COUNT(*) as total')
            ->groupBy('category', 'subtopic')
            ->orderBy('category')
            ->orderBy('subtopic')
            ->get()
            ->groupBy('category');

        $categoryTotals = Question::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('questions.import', [
            'subtopicBreakdown' => $subtopicBreakdown,
            'categoryTotals' => $categoryTotals,
            'totalQuestions' => Question::count(),
        ]);
    }

    public function store(Request $request, QuestionImportService $importService): RedirectResponse
    {
        $request->validate([
            'json_file' => ['nullable', 'file', 'mimes:json,txt', 'max:5120'],
            'json_payload' => ['nullable', 'string'],
        ]);

        if (! $request->hasFile('json_file') && blank($request->input('json_payload'))) {
            return back()
                ->withInput()
                ->with('error', 'Unggah file JSON atau tempelkan array JSON soal terlebih dahulu.');
        }

        try {
            if ($request->hasFile('json_file')) {
                $rawJson = $request->file('json_file')->get();
            } else {
                $rawJson = (string) $request->input('json_payload');
            }

            $decoded = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                return back()->withInput()->with('error', 'Format JSON harus berupa array soal.');
            }

            $items = array_is_list($decoded) ? $decoded : ($decoded['questions'] ?? null);
            if (! is_array($items)) {
                return back()->withInput()->with('error', 'Struktur JSON harus berupa array soal atau objek dengan key "questions".');
            }

            $result = $importService->importArray($items);
        } catch (JsonException $e) {
            return back()->withInput()->with('error', 'JSON tidak valid: '.$e->getMessage());
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('questions.import.index')
            ->with('success', "Berhasil mengimpor {$result['imported']} soal ({$result['created']} baru, {$result['updated']} diperbarui).");
    }
}
