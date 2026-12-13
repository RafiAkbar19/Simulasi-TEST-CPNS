<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Models\ExamAttemptQuestion;
use App\Models\Question;
use App\Services\ExamGeneratorService;
use App\Services\ExamScoringService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ExamScoringService $scoringService): View
    {
        // Auto-submit any in-progress attempts whose deadline has already passed.
        $expiredAttempts = ExamAttempt::query()
            ->where('status', ExamAttempt::STATUS_IN_PROGRESS)
            ->get();

        foreach ($expiredAttempts as $attempt) {
            $scoringService->enforceDeadlineIfExpired($attempt);
        }

        $categories = [
            Question::CATEGORY_TWK,
            Question::CATEGORY_TIU,
            Question::CATEGORY_TKP,
            Question::CATEGORY_SKB_PLP,
        ];

        $categoryStats = [];
        foreach ($categories as $category) {
            $total = Question::where('category', $category)->count();
            $seen = ExamAttemptQuestion::query()
                ->join('questions', 'exam_attempt_questions.question_id', '=', 'questions.id')
                ->where('questions.category', $category)
                ->distinct('exam_attempt_questions.question_id')
                ->count('exam_attempt_questions.question_id');

            $categoryStats[$category] = [
                'total' => $total,
                'seen' => $seen,
                'unseen' => max(0, $total - $seen),
            ];
        }

        $activeAttempt = ExamAttempt::query()
            ->where('status', ExamAttempt::STATUS_IN_PROGRESS)
            ->withCount('attemptQuestions')
            ->latest('started_at')
            ->first();

        $recentAttempts = ExamAttempt::query()
            ->withCount([
                'attemptQuestions',
                'attemptQuestions as answered_count' => fn ($q) => $q->whereNotNull('selected_option'),
            ])
            ->latest('id')
            ->limit(15)
            ->get();

        return view('dashboard', [
            'modeDefinitions' => ExamGeneratorService::modeDefinitions(),
            'categoryStats' => $categoryStats,
            'totalQuestions' => Question::count(),
            'activeAttempt' => $activeAttempt,
            'recentAttempts' => $recentAttempts,
        ]);
    }
}
