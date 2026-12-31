<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'employee_id',
    'name',
    'email',
    'phone',
    'gender',
    'department_id',
    'designation',
    'joining_date',
    'salary',
    'status',
])]
class Employee extends Model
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
            'joining_date' => 'date',
            'salary' => 'decimal:2',
        ];
    }

    /**
     * Department this employee belongs to.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * All performance evaluations for this employee.
     */
    public function performanceRecords(): HasMany
    {
        return $this->hasMany(PerformanceRecord::class);
    }

    /**
     * Most recent performance record by review date.
     */
    public function latestPerformanceRecord(): HasOne
    {
        return $this->hasOne(PerformanceRecord::class)->latestOfMany('review_date');
    }

    /**
     * Get Bootstrap badge class for employee status.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'Active' => 'bg-success-subtle text-success border border-success-subtle',
            'On Leave' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            default => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        };
    }
}
