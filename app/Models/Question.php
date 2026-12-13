<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    public const CATEGORY_TWK = 'TWK';
    public const CATEGORY_TIU = 'TIU';
    public const CATEGORY_TKP = 'TKP';
    public const CATEGORY_SKB_PLP = 'SKB_PLP';

    public const EXAM_TYPE_SKD = 'SKD';
    public const EXAM_TYPE_SKB = 'SKB';

    protected $fillable = [
        'code',
        'exam_type',
        'category',
        'subtopic',
        'difficulty',
        'question_text',
        'options',
        'answer_key',
        'option_scores',
        'rationale',
        'solving_steps',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'option_scores' => 'array',
            'solving_steps' => 'array',
        ];
    }

    public function attemptQuestions(): HasMany
    {
        return $this->hasMany(ExamAttemptQuestion::class);
    }

    public function isTkp(): bool
    {
        return $this->category === self::CATEGORY_TKP;
    }

    public function maxScore(): int
    {
        if ($this->isTkp() && is_array($this->option_scores)) {
            return (int) max($this->option_scores);
        }

        return 5;
    }

    /**
     * Determine the highest-scoring option key (especially useful for TKP).
     */
    public function bestOptionKey(): ?string
    {
        if (! $this->isTkp()) {
            return $this->answer_key;
        }

        if (! is_array($this->option_scores) || empty($this->option_scores)) {
            return null;
        }

        $scores = $this->option_scores;
        arsort($scores);

        return (string) array_key_first($scores);
    }
}
