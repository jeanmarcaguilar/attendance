<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Services\AuditService;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index()
    {
        $departments = Department::withCount('employees')->with('manager')->orderBy('name')->paginate(15);
        return view('admin.departments.index', compact('departments'));
    }

    public function create()
    {
        return view('admin.departments.form', [
            'department' => new Department,
            'managers' => Employee::where('employment_status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:departments,name'],
            'code' => ['nullable', 'string', 'max:20', 'unique:departments,code'],
            'description' => ['nullable', 'string', 'max:500'],
            'manager_id' => ['nullable', 'exists:employees,id'],
            'is_active' => ['boolean'],
        ]);
        $dept = Department::create($data);
        AuditService::log('department.created', $dept);
        return redirect()->route('admin.departments.index')->with('success', 'Department created.');
    }

    public function edit(Department $department)
    {
        return view('admin.departments.form', [
            'department' => $department,
            'managers' => Employee::where('employment_status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, Department $department)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:departments,name,'.$department->id],
            'code' => ['nullable', 'string', 'max:20', 'unique:departments,code,'.$department->id],
            'description' => ['nullable', 'string', 'max:500'],
            'manager_id' => ['nullable', 'exists:employees,id'],
            'is_active' => ['boolean'],
        ]);
        $department->update($data);
        AuditService::log('department.updated', $department);
        return redirect()->route('admin.departments.index')->with('success', 'Department updated.');
    }

    public function destroy(Department $department)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        if ($department->employees()->exists()) {
            return back()->withErrors(['name' => 'Cannot delete a department with assigned employees.']);
        }
        $department->delete();
        AuditService::log('department.deleted', $department);
        return redirect()->route('admin.departments.index')->with('success', 'Department deleted.');
    }
}
