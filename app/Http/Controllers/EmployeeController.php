<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\AuditService;
use App\Services\QRCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::with(['department', 'position', 'user', 'workSchedule', 'activeQrCode'])
            ->whereNull('deleted_at');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%$s%")->orWhere('last_name', 'like', "%$s%")
                    ->orWhere('employee_no', 'like', "%$s%")->orWhere('email', 'like', "%$s%");
            });
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('position_id')) {
            $query->where('position_id', $request->position_id);
        }
        if ($request->filled('status')) {
            $query->where('employment_status', $request->status);
        }

        $employees = $query->latest()->paginate(15)->withQueryString();
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $positions = Position::where('is_active', true)->orderBy('title')->get();

        return view('admin.employees.index', compact('employees', 'departments', 'positions'));
    }

    public function create()
    {
        return view('admin.employees.form', [
            'employee' => new Employee,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'positions' => Position::where('is_active', true)->orderBy('title')->get(),
            'schedules' => WorkSchedule::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, QRCodeService $qrService)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $this->validateEmployee($request);

        DB::transaction(function () use ($data, $request, $qrService) {
            $data['employee_no'] = $this->nextEmployeeNo();
            if ($request->hasFile('photo')) {
                $data['photo_path'] = $request->file('photo')->store('photos', 'public');
            }
            $employee = Employee::create($data);

            if ($request->boolean('create_account')) {
                $this->createUserAccount($employee, $request);
            }

            $qrService->generateFor($employee, $request->user()->id);
            AuditService::log('employee.created', $employee, $employee->only(['employee_no', 'first_name', 'last_name']));
        });

        return redirect()->route('admin.employees.index')->with('success', 'Employee registered successfully.');
    }

    public function show(Employee $employee)
    {
        $employee->load(['department', 'position', 'workSchedule', 'user', 'activeQrCode', 'scheduleAssignments.workSchedule']);
        return view('admin.employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        return view('admin.employees.form', [
            'employee' => $employee,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'positions' => Position::where('is_active', true)->orderBy('title')->get(),
            'schedules' => WorkSchedule::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Employee $employee, QRCodeService $qrService)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $this->validateEmployee($request, $employee);
        $old = $employee->only(array_keys($data));

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('photos', 'public');
        }

        DB::transaction(function () use ($employee, $data, $old, $request, $qrService) {
            $oldScheduleId = $employee->work_schedule_id;
            $employee->update($data);

            // Handle schedule assignment history
            if ($request->filled('work_schedule_id') && (int) $request->work_schedule_id !== (int) $oldScheduleId) {
                // close previous open assignment
                $employee->scheduleAssignments()->whereNull('effective_to')->latest()->first()
                    ?->update(['effective_to' => now()->toDateString()]);
                $employee->scheduleAssignments()->create([
                    'work_schedule_id' => $data['work_schedule_id'],
                    'effective_from' => now()->toDateString(),
                ]);
            }

            if ($request->boolean('create_account') && !$employee->user_id) {
                $this->createUserAccount($employee, $request);
            } elseif ($employee->user && $request->filled('account_email')
                && strcasecmp($request->input('account_email'), $employee->user->email) !== 0) {
                $employee->user->update(['email' => $request->input('account_email')]);
                AuditService::log('user.email_changed', $employee->user, ['email' => $request->input('account_email')]);
            }

            if ($request->boolean('regenerate_qr')) {
                $qrService->generateFor($employee, $request->user()->id);
            }

            AuditService::log('employee.updated', $employee, $data, $old);
        });

        return redirect()->route('admin.employees.show', $employee)->with('success', 'Employee updated.');
    }

    public function destroy(Employee $employee)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        // Never hard-delete employees with history; deactivate instead
        $hasHistory = $employee->attendanceRecords()->exists()
            || $employee->payrollRecords()->exists()
            || $employee->leaveRequests()->exists();

        if ($hasHistory) {
            $employee->update(['employment_status' => 'inactive']);
            AuditService::log('employee.deactivated', $employee, ['employment_status' => 'inactive']);
            return back()->with('success', 'Employee has historical records and was deactivated instead of deleted.');
        }

        $employee->delete();
        AuditService::log('employee.deleted', $employee);
        return redirect()->route('admin.employees.index')->with('success', 'Employee removed.');
    }

    private function validateEmployee(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($employee?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'employment_type' => ['required', Rule::in(['regular', 'probationary', 'contractual', 'part_time'])],
            'hire_date' => ['nullable', 'date'],
            'employment_status' => ['required', Rule::in(['active', 'inactive', 'resigned', 'terminated'])],
            'salary_type' => ['required', Rule::in(['monthly', 'daily', 'hourly'])],
            'salary_rate' => ['required', 'numeric', 'min:0'],
            'daily_rate' => ['nullable', 'numeric', 'min:0'],
            'work_schedule_id' => ['nullable', 'exists:work_schedules,id'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'sss_number' => ['nullable', 'string', 'max:30'],
            'philhealth_number' => ['nullable', 'string', 'max:30'],
            'pagibig_number' => ['nullable', 'string', 'max:30'],
            'tin' => ['nullable', 'string', 'max:30'],
            'create_account' => ['nullable', 'boolean'],
            'account_email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee?->user_id)],
            'account_password' => ['nullable', 'required_with:create_account', 'confirmed', Password::min(8)],
            'regenerate_qr' => ['nullable', 'boolean'],
        ]);
    }

    private function createUserAccount(Employee $employee, Request $request): void
    {
        $email = $request->input('account_email', $employee->email);
        if (!$email) {
            return;
        }
        $user = User::create([
            'name' => $employee->full_name,
            'email' => $email,
            'password' => Hash::make($request->input('account_password', 'password123')),
            'is_active' => true,
        ]);
        $user->assignRole('employee');
        $employee->update(['user_id' => $user->id]);
        AuditService::log('user.account_created', $user);
    }

    private function nextEmployeeNo(): string
    {
        $year = now()->year;
        $last = Employee::withTrashed()->where('employee_no', 'like', "EMP-{$year}-%")
            ->orderByDesc('employee_no')->value('employee_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
        return sprintf('EMP-%d-%04d', $year, $seq);
    }
}
