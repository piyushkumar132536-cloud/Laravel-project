<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\PerformanceRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the role-tailored dashboard view.
     */
    public function index(): View
    {
        $user = Auth::user();
        $userRole = $user?->role ?? 'Manager';

        $totalEmployees = Employee::count();
        $activeEmployees = Employee::where('status', 'Active')->count();
        $onLeaveEmployees = Employee::where('status', 'On Leave')->count();
        $inactiveEmployees = Employee::where('status', 'Inactive')->count();
        $totalDepartments = Department::count();
        $totalReviews = PerformanceRecord::count();
        $averageScore = round((float) (PerformanceRecord::avg('overall_score') ?? 0), 2);

        // User account breakdown (used prominently on Admin Panel)
        $totalUsers = User::count();
        $usersByRole = [
            'Admin' => User::where('role', 'Admin')->count(),
            'HR' => User::where('role', 'HR')->count(),
            'Manager' => User::where('role', 'Manager')->count(),
        ];

        // Review coverage (used on HR & Manager Panels)
        $reviewedEmployeeCount = Employee::has('performanceRecords')->count();
        $unreviewedCount = max(0, $totalEmployees - $reviewedEmployeeCount);

        // Recently hired staff (HR Panel)
        $recentHires = Employee::with('department')
            ->orderByDesc('joining_date')
            ->take(5)
            ->get();

        // Department headcount & average cards (HR Panel)
        $departmentCards = Department::withCount('employees')
            ->withAvg('performanceRecords as avg_score', 'overall_score')
            ->orderBy('department_name')
            ->get();

        // Pending / oldest review queue (Manager Panel)
        $pendingReviewQueue = Employee::with(['department', 'latestPerformanceRecord'])
            ->withCount('performanceRecords')
            ->get()
            ->sortBy(function (Employee $emp): string {
                return $emp->latestPerformanceRecord
                    ? $emp->latestPerformanceRecord->review_date->format('Y-m-d')
                    : '0000-00-00';
            })
            ->take(6)
            ->values();

        // Top performing employees based on their average overall score
        $topPerformers = Employee::with('department')
            ->withAvg('performanceRecords as avg_score', 'overall_score')
            ->withCount('performanceRecords')
            ->has('performanceRecords')
            ->orderByDesc('avg_score')
            ->take(5)
            ->get();

        // Employees needing improvement (average score below 65)
        $needsImprovement = Employee::with('department')
            ->withAvg('performanceRecords as avg_score', 'overall_score')
            ->withCount('performanceRecords')
            ->has('performanceRecords')
            ->get()
            ->filter(fn (Employee $employee): bool => (float) $employee->avg_score < 65)
            ->sortBy('avg_score')
            ->take(5)
            ->values();

        // Recent performance evaluations
        $recentRecords = PerformanceRecord::with('employee.department')
            ->orderByDesc('review_date')
            ->orderByDesc('id')
            ->take(7)
            ->get();

        // Department-wise average score for chart (portable across SQLite & MySQL)
        $departments = Department::with('performanceRecords')->orderBy('department_name')->get();
        $departmentLabels = [];
        $departmentAverages = [];

        foreach ($departments as $department) {
            $departmentLabels[] = $department->department_name;
            $departmentAverages[] = round((float) ($department->performanceRecords->avg('overall_score') ?? 0), 2);
        }

        // Grade distribution for doughnut chart
        $gradeOrder = [
            'Excellent (A)',
            'Very Good (B)',
            'Good (C)',
            'Average (D)',
            'Needs Improvement (E)',
        ];

        $gradeCountsRaw = PerformanceRecord::selectRaw('performance_grade, COUNT(*) as total')
            ->groupBy('performance_grade')
            ->pluck('total', 'performance_grade');

        $gradeCounts = [];
        foreach ($gradeOrder as $grade) {
            $gradeCounts[] = (int) ($gradeCountsRaw[$grade] ?? 0);
        }

        // Monthly average trend (portable across SQLite & MySQL)
        $monthlyGroups = PerformanceRecord::orderBy('review_date')
            ->get(['review_date', 'overall_score'])
            ->groupBy(fn (PerformanceRecord $record): string => Carbon::parse($record->review_date)->format('Y-m'))
            ->sortKeys()
            ->take(-6);

        $monthlyLabels = [];
        $monthlyAverages = [];
        foreach ($monthlyGroups as $ym => $items) {
            $monthlyLabels[] = Carbon::createFromFormat('Y-m', $ym)->format('M Y');
            $monthlyAverages[] = round((float) $items->avg('overall_score'), 2);
        }

        return view('dashboard.index', compact(
            'userRole',
            'totalEmployees',
            'activeEmployees',
            'onLeaveEmployees',
            'inactiveEmployees',
            'totalDepartments',
            'totalReviews',
            'averageScore',
            'totalUsers',
            'usersByRole',
            'reviewedEmployeeCount',
            'unreviewedCount',
            'recentHires',
            'departmentCards',
            'pendingReviewQueue',
            'topPerformers',
            'needsImprovement',
            'recentRecords',
            'departmentLabels',
            'departmentAverages',
            'gradeOrder',
            'gradeCounts',
            'monthlyLabels',
            'monthlyAverages',
        ));
    }
}
