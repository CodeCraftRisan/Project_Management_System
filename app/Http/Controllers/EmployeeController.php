<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:active,inactive',
            'department' => 'nullable|string|max:100',
        ]);
        $employees = Employee::query();
        if ($request->filled('q')) {
            $term = '%'.$filters['q'].'%';
            $employees->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('email', 'like', $term)->orWhere('code', 'like', $term));
        }
        if ($request->filled('status')) {
            $employees->where('active', $filters['status'] === 'active');
        }
        if ($request->filled('department')) {
            $employees->where('department', $filters['department']);
        }

        return inertia('Employees', [
            'employees' => $employees->orderBy('name')->orderBy('id')->paginate(12)->appends($filters),
            'departments' => Employee::distinct()->orderBy('department')->pluck('department'),
            'filters' => $filters,
        ]);
    }

    private function fields(Request $request, ?Employee $employee = null): array
    {
        $request->merge(['code' => strtoupper((string) $request->string('code'))]);
        return $request->validate([
            'code' => ['required', 'alpha_dash:ascii', 'max:32', Rule::unique('employees')->ignore($employee?->id)],
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:180', Rule::unique('employees')->ignore($employee?->id)],
            'department' => 'required|string|max:100',
            'position' => 'required|string|max:100',
            'joined_on' => 'required|date_format:Y-m-d',
            'active' => 'required|boolean',
        ]);
    }

    public function store(Request $request)
    {
        Employee::create($this->fields($request));
        return to_route('employees.index')->with('success', 'Employee added.');
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->fields($request, $employee));
        return back()->with('success', 'Employee updated.');
    }
}
