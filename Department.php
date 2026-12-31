<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['department_name', 'description'])]
class Department extends Model
{
    use HasFactory;

    /**
     * Employees assigned to this department.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Performance records for employees in this department.
     */
    public function performanceRecords(): HasManyThrough
    {
        return $this->hasManyThrough(PerformanceRecord::class, Employee::class);
    }
}
