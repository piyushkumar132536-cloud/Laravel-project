<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Display a listing of employees with search and department/status filters.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $departmentId = $request->query('department_id');
        $status = $request->query('status');

        $employees = Employee::with('department')
            ->withAvg('performanceRecords as avg_score', 'overall_score')
            ->withCount('performanceRecords')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('employee_id', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $departments = Department::orderBy('department_name')->get();

        return view('employees.index', compact(
            'employees',
            'departments',
            'search',
            'departmentId',
            'status',
        ));
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create(): View
    {
        $departments = Department::orderBy('department_name')->get();
        $suggestedId = $this->generateSuggestedEmployeeId();

        return view('employees.create', compact('departments', 'suggestedId'));
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $employee = Employee::create($request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Employee "'.$employee->name.'" added successfully.');
    }

    /**
     * Display the employee profile and performance history.
     */
    public function show(Employee $employee): View
    {
        $employee->load('department');

        $records = $employee->performanceRecords()
            ->orderByDesc('review_date')
            ->orderByDesc('id')
            ->get();

        $averageScore = round((float) ($records->avg('overall_score') ?? 0), 2);
        $highestScore = round((float) ($records->max('overall_score') ?? 0), 2);
        $latestRecord = $records->first();

        $chartRecords = $records->sortBy('review_date')->values();
        $chartLabels = $chartRecords->map(fn ($r) => $r->review_period)->values();
        $chartScores = $chartRecords->map(fn ($r) => (float) $r->overall_score)->values();

        return view('employees.show', compact(
            'employee',
            'records',
            'averageScore',
            'highestScore',
            'latestRecord',
            'chartLabels',
            'chartScores',
        ));
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit(Employee $employee): View
    {
        $departments = Department::orderBy('department_name')->get();

        return view('employees.edit', compact('employee', 'departments'));
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Employee information updated successfully.');
    }

    /**
     * Remove the specified employee and their associated performance records.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        $name = $employee->name;
        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee "'.$name.'" deleted successfully.');
    }

    /**
     * Suggest the next sequential employee code (e.g. EMP-1013).
     */
    private function generateSuggestedEmployeeId(): string
    {
        $nextNumber = 1001;
        $latest = Employee::where('employee_id', 'like', 'EMP-%')
            ->pluck('employee_id')
            ->map(function (string $code): int {
                return (int) preg_replace('/\D+/', '', $code);
            })
            ->max();

        if ($latest && $latest >= 1001) {
            $nextNumber = $latest + 1;
        }

        return 'EMP-'.$nextNumber;
    }
}
