<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Models\Question;
use App\Services\ExamGeneratorService;
use App\Services\ExamScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ExamController extends Controller
{
    public function store(Request $request, ExamGeneratorService $generator): RedirectResponse
    {
        $validTypes = array_keys(ExamGeneratorService::modeDefinitions());

        $validated = $request->validate([
            'exam_type' => ['required', 'string', Rule::in($validTypes)],
            'question_count' => ['nullable', 'integer', 'min:5', 'max:110'],
        ]);

        try {
            $attempt = $generator->generateAttempt(
                $validated['exam_type'],
                isset($validated['question_count']) ? (int) $validated['question_count'] : null
            );
        } catch (Throwable $e) {
            return redirect()
                ->route('dashboard')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('exams.show', $attempt);
    }

    public function show(ExamAttempt $attempt, ExamScoringService $scoringService): View|RedirectResponse
    {
        $attempt = $scoringService->enforceDeadlineIfExpired($attempt);

        if ($attempt->isSubmitted()) {
            return redirect()->route('exams.review', $attempt);
        }

        $attempt->load('attemptQuestions.question');

        $questionsPayload = $attempt->attemptQuestions->map(function ($item) {
            $q = $item->question;

            return [
                'attempt_question_id' => $item->id,
                'order' => $item->question_order,
                'code' => $q->code,
                'category' => $q->category,
                'subtopic' => $q->subtopic,
                'difficulty' => $q->difficulty,
                'question_text' => $q->question_text,
                'options' => $q->options,
                'selected_option' => $item->selected_option,
                'is_unsure' => (bool) $item->is_unsure,
            ];
        })->values();

        return view('exams.take', [
            'attempt' => $attempt,
            'questionsPayload' => $questionsPayload,
            'remainingSeconds' => $attempt->remainingSeconds(),
        ]);
    }

    public function saveAnswer(Request $request, ExamAttempt $attempt, ExamScoringService $scoringService): JsonResponse
    {
        $attempt = $scoringService->enforceDeadlineIfExpired($attempt);

        if ($attempt->isSubmitted()) {
            return response()->json([
                'ok' => false,
                'expired' => true,
                'message' => 'Waktu ujian telah habis dan ujian sudah dikunci otomatis.',
                'redirect_url' => route('exams.review', $attempt),
            ], 409);
        }

        $validated = $request->validate([
            'attempt_question_id' => ['required', 'integer'],
            'selected_option' => ['nullable', Rule::in(['A', 'B', 'C', 'D', 'E'])],
            'is_unsure' => ['required', 'boolean'],
        ]);

        $attemptQuestion = $attempt->attemptQuestions()
            ->whereKey($validated['attempt_question_id'])
            ->firstOrFail();

        $attemptQuestion->update([
            'selected_option' => $validated['selected_option'],
            'is_unsure' => $validated['is_unsure'],
        ]);

        return response()->json([
            'ok' => true,
            'expired' => false,
            'attempt_question_id' => $attemptQuestion->id,
            'selected_option' => $attemptQuestion->selected_option,
            'is_unsure' => (bool) $attemptQuestion->is_unsure,
            'remaining_seconds' => $attempt->remainingSeconds(),
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    public function submit(Request $request, ExamAttempt $attempt, ExamScoringService $scoringService): JsonResponse|RedirectResponse
    {
        $attempt = $scoringService->scoreAndSubmit($attempt);
        $reviewUrl = route('exams.review', $attempt);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect_url' => $reviewUrl,
            ]);
        }

        return redirect($reviewUrl);
    }

    public function review(Request $request, ExamAttempt $attempt, ExamScoringService $scoringService): View|RedirectResponse
    {
        $attempt = $scoringService->enforceDeadlineIfExpired($attempt);

        if (! $attempt->isSubmitted()) {
            return redirect()->route('exams.show', $attempt);
        }

        $attempt->load('attemptQuestions.question');

        $items = $attempt->attemptQuestions;

        $presentCategories = $items
            ->map(fn ($item) => $item->question?->category)
            ->filter()
            ->unique()
            ->values();

        $categoryBreakdown = [];
        foreach ([Question::CATEGORY_TWK, Question::CATEGORY_TIU, Question::CATEGORY_TKP, Question::CATEGORY_SKB_PLP] as $cat) {
            $catItems = $items->filter(fn ($i) => $i->question?->category === $cat);
            if ($catItems->isEmpty()) {
                continue;
            }

            $maxScore = $catItems->sum(fn ($i) => $i->question->maxScore());
            $earnedScore = $catItems->sum('earned_score');
            $passingGrade = match ($cat) {
                Question::CATEGORY_TWK => ExamAttempt::PASSING_GRADE_TWK,
                Question::CATEGORY_TIU => ExamAttempt::PASSING_GRADE_TIU,
                Question::CATEGORY_TKP => ExamAttempt::PASSING_GRADE_TKP,
                default => null,
            };

            $categoryBreakdown[$cat] = [
                'count' => $catItems->count(),
                'answered' => $catItems->filter(fn ($i) => $i->isAnswered())->count(),
                'correct_or_max' => $catItems->filter(fn ($i) => $i->isCorrectOrMax())->count(),
                'earned_score' => $earnedScore,
                'max_score' => $maxScore,
                'passing_grade' => $attempt->exam_type === ExamAttempt::TYPE_SKD ? $passingGrade : null,
                'passed' => ($attempt->exam_type === ExamAttempt::TYPE_SKD && $passingGrade !== null)
                    ? $earnedScore >= $passingGrade
                    : null,
            ];
        }

        $summary = [
            'total_questions' => $items->count(),
            'answered' => $items->filter(fn ($i) => $i->isAnswered())->count(),
            'unanswered' => $items->filter(fn ($i) => ! $i->isAnswered())->count(),
            'unsure' => $items->filter(fn ($i) => $i->is_unsure)->count(),
            'correct_or_max' => $items->filter(fn ($i) => $i->isCorrectOrMax())->count(),
            'not_max_or_wrong' => $items->filter(fn ($i) => ! $i->isCorrectOrMax())->count(),
            'max_possible_score' => $items->sum(fn ($i) => $i->question?->maxScore() ?? 5),
        ];

        $initialFilter = $request->query('filter', 'all');
        if (! in_array($initialFilter, ['all', 'incorrect', 'unsure'], true)) {
            $initialFilter = 'all';
        }

        $initialCategory = $request->query('category', 'ALL');
        if ($initialCategory !== 'ALL' && ! $presentCategories->contains($initialCategory)) {
            $initialCategory = 'ALL';
        }

        return view('exams.review', [
            'attempt' => $attempt,
            'items' => $items,
            'summary' => $summary,
            'categoryBreakdown' => $categoryBreakdown,
            'presentCategories' => $presentCategories,
            'initialFilter' => $initialFilter,
            'initialCategory' => $initialCategory,
        ]);
    }
}
