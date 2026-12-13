<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    use HasFactory;

    public const TYPE_SKD = 'SKD';
    public const TYPE_SKB = 'SKB';
    public const TYPE_PRACTICE_TWK = 'LATIHAN_TWK';
    public const TYPE_PRACTICE_TIU = 'LATIHAN_TIU';
    public const TYPE_PRACTICE_TKP = 'LATIHAN_TKP';
    public const TYPE_PRACTICE_SKB = 'LATIHAN_SKB_PLP';

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';

    public const PASSING_GRADE_TWK = 65;
    public const PASSING_GRADE_TIU = 80;
    public const PASSING_GRADE_TKP = 166;

    protected $fillable = [
        'exam_type',
        'status',
        'started_at',
        'finished_at',
        'duration_seconds',
        'score_twk',
        'score_tiu',
        'score_tkp',
        'score_skb',
        'total_score',
        'is_passed',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_seconds' => 'integer',
            'score_twk' => 'integer',
            'score_tiu' => 'integer',
            'score_tkp' => 'integer',
            'score_skb' => 'integer',
            'total_score' => 'integer',
            'is_passed' => 'boolean',
        ];
    }

    public function attemptQuestions(): HasMany
    {
        return $this->hasMany(ExamAttemptQuestion::class)->orderBy('question_order');
    }

    public function expiresAt(): CarbonInterface
    {
        return $this->started_at->copy()->addSeconds($this->duration_seconds);
    }

    public function remainingSeconds(?CarbonInterface $now = null): int
    {
        if ($this->status === self::STATUS_SUBMITTED) {
            return 0;
        }

        $now ??= now();
        $remaining = (int) $now->diffInSeconds($this->expiresAt(), false);

        return max(0, $remaining);
    }

    public function isExpired(?CarbonInterface $now = null): bool
    {
        if ($this->status === self::STATUS_SUBMITTED) {
            return false;
        }

        $now ??= now();

        return $now->greaterThanOrEqualTo($this->expiresAt());
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function modeLabel(): string
    {
        return match ($this->exam_type) {
            self::TYPE_SKD => 'Simulasi SKD (TWK, TIU, TKP)',
            self::TYPE_SKB => 'Simulasi SKB PLP Ahli Pertama',
            self::TYPE_PRACTICE_TWK => 'Latihan Fokus TWK',
            self::TYPE_PRACTICE_TIU => 'Latihan Fokus TIU',
            self::TYPE_PRACTICE_TKP => 'Latihan Fokus TKP',
            self::TYPE_PRACTICE_SKB => 'Latihan Fokus SKB PLP',
            default => $this->exam_type,
        };
    }
}
