<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'employee_id',
    'review_date',
    'review_period',
    'productivity_score',
    'quality_score',
    'communication_score',
    'teamwork_score',
    'punctuality_score',
    'overall_score',
    'performance_grade',
    'strengths',
    'weaknesses',
    'remarks',
])]
class PerformanceRecord extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'review_date' => 'date',
            'productivity_score' => 'decimal:2',
            'quality_score' => 'decimal:2',
            'communication_score' => 'decimal:2',
            'teamwork_score' => 'decimal:2',
            'punctuality_score' => 'decimal:2',
            'overall_score' => 'decimal:2',
        ];
    }

    /**
     * Automatically keep overall_score and performance_grade accurate whenever saved.
     */
    protected static function booted(): void
    {
        static::saving(function (PerformanceRecord $record): void {
            $overall = self::calculateOverallScore(
                (float) $record->productivity_score,
                (float) $record->quality_score,
                (float) $record->communication_score,
                (float) $record->teamwork_score,
                (float) $record->punctuality_score,
            );

            $record->overall_score = $overall;
            $record->performance_grade = self::determineGrade($overall);
        });
    }

    /**
     * Employee being evaluated.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Calculate the average of the five performance scores.
     */
    public static function calculateOverallScore(
        float $productivity,
        float $quality,
        float $communication,
        float $teamwork,
        float $punctuality,
    ): float {
        return round(($productivity + $quality + $communication + $teamwork + $punctuality) / 5, 2);
    }

    /**
     * Determine performance grade from overall score.
     */
    public static function determineGrade(float $score): string
    {
        if ($score >= 90) {
            return 'Excellent (A)';
        }

        if ($score >= 80) {
            return 'Very Good (B)';
        }

        if ($score >= 70) {
            return 'Good (C)';
        }

        if ($score >= 60) {
            return 'Average (D)';
        }

        return 'Needs Improvement (E)';
    }

    /**
     * Bootstrap badge classes matching a grade string.
     */
    public static function gradeBadgeClass(string $grade): string
    {
        return match ($grade) {
            'Excellent (A)' => 'bg-success-subtle text-success border border-success-subtle',
            'Very Good (B)' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'Good (C)' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'Average (D)' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            default => 'bg-danger-subtle text-danger border border-danger-subtle',
        };
    }

    /**
     * Progress bar color class matching a numeric score.
     */
    public static function scoreColorClass(float $score): string
    {
        if ($score >= 90) {
            return 'bg-success';
        }

        if ($score >= 80) {
            return 'bg-primary';
        }

        if ($score >= 70) {
            return 'bg-info';
        }

        if ($score >= 60) {
            return 'bg-warning';
        }

        return 'bg-danger';
    }
}
