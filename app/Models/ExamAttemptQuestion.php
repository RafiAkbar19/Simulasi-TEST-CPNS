<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttemptQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_attempt_id',
        'question_id',
        'question_order',
        'selected_option',
        'is_unsure',
        'earned_score',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question_order' => 'integer',
            'is_unsure' => 'boolean',
            'earned_score' => 'integer',
        ];
    }

    public function examAttempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function isAnswered(): bool
    {
        return $this->selected_option !== null && $this->selected_option !== '';
    }

    public function isCorrectOrMax(): bool
    {
        $question = $this->question;
        if (! $question) {
            return false;
        }

        if ($question->isTkp()) {
            return $this->earned_score >= $question->maxScore();
        }

        return $this->isAnswered() && $this->selected_option === $question->answer_key;
    }
}
