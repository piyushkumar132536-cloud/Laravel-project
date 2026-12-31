<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePerformanceRequest;
use App\Http\Requests\UpdatePerformanceRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PerformanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerformanceController extends Controller
{
    /**
     * Display performance records with search and multi-field filtering.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $employeeId = $request->query('employee_id');
        $departmentId = $request->query('department_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $grade = $request->query('grade');

        $records = PerformanceRecord::with('employee.department')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('review_period', 'like', "%{$search}%")
                        ->orWhere('performance_grade', 'like', "%{$search}%")
                        ->orWhere('remarks', 'like', "%{$search}%")
                        ->orWhereHas('employee', function ($eq) use ($search) {
                            $eq->where('name', 'like', "%{$search}%")
                                ->orWhere('employee_id', 'like', "%{$search}%");
                        });
                });
            })
            ->when($employeeId, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($departmentId, function ($query) use ($departmentId) {
                $query->whereHas('employee', fn ($eq) => $eq->where('department_id', $departmentId));
            })
            ->when($dateFrom, fn ($query) => $query->whereDate('review_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('review_date', '<=', $dateTo))
            ->when($grade, fn ($query) => $query->where('performance_grade', $grade))
            ->orderByDesc('review_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $employees = Employee::with('department')->orderBy('name')->get();
        $departments = Department::orderBy('department_name')->get();
        $grades = [
            'Excellent (A)',
            'Very Good (B)',
            'Good (C)',
            'Average (D)',
            'Needs Improvement (E)',
        ];

        return view('performance.index', compact(
            'records',
            'employees',
            'departments',
            'grades',
            'search',
            'employeeId',
            'departmentId',
            'dateFrom',
            'dateTo',
            'grade',
        ));
    }

    /**
     * Show the form for creating a new performance evaluation.
     */
    public function create(Request $request): View
    {
        $employees = Employee::with('department')->orderBy('name')->get();
        $selectedEmployeeId = $request->query('employee_id');

        return view('performance.create', compact('employees', 'selectedEmployeeId'));
    }

    /**
     * Store a newly created performance record in storage.
     */
    public function store(StorePerformanceRequest $request): RedirectResponse
    {
        $record = PerformanceRecord::create($request->validated());

        return redirect()
            ->route('performance.show', $record)
            ->with('success', 'Performance evaluation saved. Overall Score: '.$record->overall_score.' ('.$record->performance_grade.').');
    }

    /**
     * Display the specified performance record details.
     */
    public function show(PerformanceRecord $performance): View
    {
        $performance->load('employee.department');

        return view('performance.show', compact('performance'));
    }

    /**
     * Show the form for editing the specified performance record.
     */
    public function edit(PerformanceRecord $performance): View
    {
        $employees = Employee::with('department')->orderBy('name')->get();

        return view('performance.edit', compact('performance', 'employees'));
    }

    /**
     * Update the specified performance record in storage.
     */
    public function update(UpdatePerformanceRequest $request, PerformanceRecord $performance): RedirectResponse
    {
        $performance->update($request->validated());

        return redirect()
            ->route('performance.show', $performance)
            ->with('success', 'Performance evaluation updated. Overall Score: '.$performance->overall_score.' ('.$performance->performance_grade.').');
    }

    /**
     * Remove the specified obsolete performance record from storage.
     */
    public function destroy(PerformanceRecord $performance): RedirectResponse
    {
        $performance->delete();

        return redirect()
            ->route('performance.index')
            ->with('success', 'Performance record deleted successfully.');
    }
}
