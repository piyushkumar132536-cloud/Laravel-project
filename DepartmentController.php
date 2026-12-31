<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Display a list of departments with employee counts and averages.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $departments = Department::withCount('employees')
            ->with(['employees' => function ($query) {
                $query->withAvg('performanceRecords as avg_score', 'overall_score')
                    ->orderBy('name');
            }])
            ->withAvg('performanceRecords as avg_score', 'overall_score')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('department_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->orderBy('department_name')
            ->paginate(10)
            ->withQueryString();

        return view('departments.index', compact('departments', 'search'));
    }

    /**
     * Show the form for creating a new department.
     */
    public function create(): View
    {
        return view('departments.create');
    }

    /**
     * Store a newly created department in storage.
     */
    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        Department::create($request->validated());

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department created successfully.');
    }

    /**
     * Display department details and its employees.
     */
    public function show(Department $department): View
    {
        $department->load(['employees' => function ($query) {
            $query->withAvg('performanceRecords as avg_score', 'overall_score')
                ->withCount('performanceRecords')
                ->orderBy('name');
        }]);

        $averageScore = round((float) ($department->performanceRecords()->avg('overall_score') ?? 0), 2);
        $totalReviews = $department->performanceRecords()->count();

        return view('departments.show', compact('department', 'averageScore', 'totalReviews'));
    }

    /**
     * Show the form for editing the specified department.
     */
    public function edit(Department $department): View
    {
        return view('departments.edit', compact('department'));
    }

    /**
     * Update the specified department in storage.
     */
    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department updated successfully.');
    }

    /**
     * Remove the specified department if it has no assigned employees.
     */
    public function destroy(Department $department): RedirectResponse
    {
        if ($department->employees()->exists()) {
            return redirect()
                ->route('departments.index')
                ->with('error', 'Cannot delete "'.$department->department_name.'" because it still has assigned employees. Reassign or remove them first.');
        }

        $department->delete();

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department deleted successfully.');
    }
}
