<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\Question;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ExamScoringService
{
    public function enforceDeadlineIfExpired(ExamAttempt $attempt): ExamAttempt
    {
        if ($attempt->status === ExamAttempt::STATUS_IN_PROGRESS && $attempt->isExpired()) {
            return $this->scoreAndSubmit($attempt, $attempt->expiresAt());
        }

        return $attempt;
    }

    public function scoreAndSubmit(ExamAttempt $attempt, ?CarbonInterface $submittedAt = null): ExamAttempt
    {
        if ($attempt->isSubmitted()) {
            return $attempt;
        }

        return DB::transaction(function () use ($attempt, $submittedAt): ExamAttempt {
            $lockedAttempt = ExamAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAttempt->isSubmitted()) {
                return $lockedAttempt;
            }

            $lockedAttempt->load('attemptQuestions.question');

            $scoreTwk = 0;
            $scoreTiu = 0;
            $scoreTkp = 0;
            $scoreSkb = 0;

            foreach ($lockedAttempt->attemptQuestions as $attemptQuestion) {
                $question = $attemptQuestion->question;
                if (! $question) {
                    continue;
                }

                $earned = $this->calculateQuestionScore($question, $attemptQuestion->selected_option);

                if ($attemptQuestion->earned_score !== $earned) {
                    $attemptQuestion->earned_score = $earned;
                    $attemptQuestion->save();
                }

                match ($question->category) {
                    Question::CATEGORY_TWK => $scoreTwk += $earned,
                    Question::CATEGORY_TIU => $scoreTiu += $earned,
                    Question::CATEGORY_TKP => $scoreTkp += $earned,
                    Question::CATEGORY_SKB_PLP => $scoreSkb += $earned,
                    default => null,
                };
            }

            $totalScore = $scoreTwk + $scoreTiu + $scoreTkp + $scoreSkb;

            $isPassed = null;
            if ($lockedAttempt->exam_type === ExamAttempt::TYPE_SKD) {
                $isPassed = $scoreTwk >= ExamAttempt::PASSING_GRADE_TWK
                    && $scoreTiu >= ExamAttempt::PASSING_GRADE_TIU
                    && $scoreTkp >= ExamAttempt::PASSING_GRADE_TKP;
            }

            $effectiveFinish = $submittedAt ?? now();
            $expiresAt = $lockedAttempt->expiresAt();
            if ($effectiveFinish->greaterThan($expiresAt)) {
                $effectiveFinish = $expiresAt;
            }

            $lockedAttempt->update([
                'status' => ExamAttempt::STATUS_SUBMITTED,
                'finished_at' => $effectiveFinish,
                'score_twk' => $scoreTwk,
                'score_tiu' => $scoreTiu,
                'score_tkp' => $scoreTkp,
                'score_skb' => $scoreSkb,
                'total_score' => $totalScore,
                'is_passed' => $isPassed,
            ]);

            return $lockedAttempt->fresh(['attemptQuestions.question']);
        });
    }

    public function calculateQuestionScore(Question $question, ?string $selectedOption): int
    {
        if ($selectedOption === null || $selectedOption === '') {
            return 0;
        }

        if ($question->isTkp()) {
            $scores = $question->option_scores ?? [];

            return (int) ($scores[$selectedOption] ?? 0);
        }

        return $selectedOption === $question->answer_key ? 5 : 0;
    }
}
