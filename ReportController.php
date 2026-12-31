<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\PerformanceRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Display interactive performance reports and analytics charts.
     */
    public function index(Request $request): View
    {
        $selectedEmployeeId = $request->query('employee_id');
        $selectedDepartmentId = $request->query('department_id');

        $employees = Employee::with('department')->orderBy('name')->get();
        $departments = Department::orderBy('department_name')->get();

        // Individual employee report
        $selectedEmployee = null;
        $individualRecords = collect();
        $individualAvg = 0;

        if ($selectedEmployeeId) {
            $selectedEmployee = Employee::with('department')->find($selectedEmployeeId);
            if ($selectedEmployee) {
                $individualRecords = $selectedEmployee->performanceRecords()
                    ->orderBy('review_date')
                    ->get();
                $individualAvg = round((float) ($individualRecords->avg('overall_score') ?? 0), 2);
            }
        }

        // Department-wise performance summary
        $departmentSummary = Department::with(['employees', 'performanceRecords'])
            ->when($selectedDepartmentId, fn ($q) => $q->where('id', $selectedDepartmentId))
            ->orderBy('department_name')
            ->get()
            ->map(function (Department $department): array {
                $records = $department->performanceRecords;
                $avg = round((float) ($records->avg('overall_score') ?? 0), 2);

                return [
                    'id' => $department->id,
                    'name' => $department->department_name,
                    'employee_count' => $department->employees->count(),
                    'review_count' => $records->count(),
                    'avg_score' => $avg,
                    'avg_grade' => $records->isNotEmpty()
                        ? PerformanceRecord::determineGrade($avg)
                        : 'N/A',
                    'highest_score' => round((float) ($records->max('overall_score') ?? 0), 2),
                    'lowest_score' => round((float) ($records->min('overall_score') ?? 0), 2),
                ];
            });

        // Monthly performance reports (portable across SQLite & MySQL)
        $monthlySummary = PerformanceRecord::with('employee')
            ->when($selectedDepartmentId, function ($query) use ($selectedDepartmentId) {
                $query->whereHas('employee', fn ($eq) => $eq->where('department_id', $selectedDepartmentId));
            })
            ->orderBy('review_date')
            ->get()
            ->groupBy(fn (PerformanceRecord $r): string => Carbon::parse($r->review_date)->format('Y-m'))
            ->sortKeys()
            ->map(function ($group, string $ym): array {
                $avg = round((float) $group->avg('overall_score'), 2);

                return [
                    'month_key' => $ym,
                    'month_label' => Carbon::createFromFormat('Y-m', $ym)->format('F Y'),
                    'short_label' => Carbon::createFromFormat('Y-m', $ym)->format('M Y'),
                    'review_count' => $group->count(),
                    'avg_productivity' => round((float) $group->avg('productivity_score'), 2),
                    'avg_quality' => round((float) $group->avg('quality_score'), 2),
                    'avg_communication' => round((float) $group->avg('communication_score'), 2),
                    'avg_teamwork' => round((float) $group->avg('teamwork_score'), 2),
                    'avg_punctuality' => round((float) $group->avg('punctuality_score'), 2),
                    'avg_overall' => $avg,
                    'grade' => PerformanceRecord::determineGrade($avg),
                ];
            })
            ->values();

        // Top 10 performing employees
        $topEmployees = Employee::with('department')
            ->withAvg('performanceRecords as avg_score', 'overall_score')
            ->withCount('performanceRecords')
            ->has('performanceRecords')
            ->when($selectedDepartmentId, fn ($q) => $q->where('department_id', $selectedDepartmentId))
            ->orderByDesc('avg_score')
            ->take(10)
            ->get();

        // Employees requiring improvement (average score below 70)
        $improvementEmployees = Employee::with('department')
            ->withAvg('performanceRecords as avg_score', 'overall_score')
            ->withCount('performanceRecords')
            ->has('performanceRecords')
            ->when($selectedDepartmentId, fn ($q) => $q->where('department_id', $selectedDepartmentId))
            ->get()
            ->filter(fn (Employee $e): bool => (float) $e->avg_score < 70)
            ->sortBy('avg_score')
            ->values();

        return view('reports.index', compact(
            'employees',
            'departments',
            'selectedEmployeeId',
            'selectedDepartmentId',
            'selectedEmployee',
            'individualRecords',
            'individualAvg',
            'departmentSummary',
            'monthlySummary',
            'topEmployees',
            'improvementEmployees',
        ));
    }
}
