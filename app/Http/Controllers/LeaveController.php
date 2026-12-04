<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    // ---------- Employee ----------

    public function index(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $requests = LeaveRequest::where('employee_id', $employee->id)
            ->with('leaveType')->latest()->paginate(10);

        $year = now()->year;
        $balances = LeaveBalance::where('employee_id', $employee->id)
            ->where('year', $year)->with('leaveType')->get();

        $leaveTypes = LeaveType::where('is_active', true)->get();

        return view('employee.leave.index', compact('requests', 'balances', 'leaveTypes', 'employee'));
    }

    public function store(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $data = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $leaveType = LeaveType::findOrFail($data['leave_type_id']);
        if ($leaveType->requires_attachment && !$request->hasFile('attachment')) {
            return back()->withErrors(['attachment' => 'This leave type requires a supporting document.']);
        }

        // Count working days (exclude rest days & holidays)
        $days = $this->countLeaveDays($employee, Carbon::parse($data['start_date']), Carbon::parse($data['end_date']));

        DB::transaction(function () use ($data, $request, $employee, $days, $leaveType) {
            $attachmentPath = $request->hasFile('attachment')
                ? $request->file('attachment')->store('leave', 'public') : null;

            LeaveRequest::create([
                'employee_id' => $employee->id,
                'leave_type_id' => $data['leave_type_id'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'days' => $days,
                'reason' => $data['reason'],
                'attachment_path' => $attachmentPath,
                'status' => 'pending',
            ]);
        });

        return back()->with('success', 'Leave request submitted for approval.');
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest)
    {
        abort_unless($leaveRequest->employee_id === $request->user()->employee?->id, 403);
        abort_unless($leaveRequest->status === 'pending', 422, 'Only pending requests can be cancelled.');
        $leaveRequest->delete();
        return back()->with('success', 'Leave request cancelled.');
    }

    // ---------- Admin / CEO ----------

    public function manage(Request $request)
    {
        $query = LeaveRequest::with(['employee.department', 'leaveType'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('department_id')) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->department_id));
        }
        $requests = $query->paginate(15)->withQueryString();
        $departments = Department::orderBy('name')->get();

        return view('admin.leave.index', compact('requests', 'departments'));
    }

    public function approve(Request $request, LeaveRequest $leaveRequest)
    {
        $this->authorizeDecision($request, $leaveRequest);

        DB::transaction(function () use ($leaveRequest, $request) {
            $leaveRequest->update([
                'status' => 'approved',
                'remarks' => $request->input('remarks'),
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
            $this->updateBalance($leaveRequest, 'increment');
        });

        AuditService::log('leave.approved', $leaveRequest);
        $this->notifyEmployee($leaveRequest, 'approved');
        return back()->with('success', 'Leave request approved.');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        $this->authorizeDecision($request, $leaveRequest);

        $request->validate(['remarks' => ['required', 'string', 'max:500']]);

        $leaveRequest->update([
            'status' => 'rejected',
            'remarks' => $request->remarks,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AuditService::log('leave.rejected', $leaveRequest);
        $this->notifyEmployee($leaveRequest, 'rejected');
        return back()->with('success', 'Leave request rejected.');
    }

    public function balances(Request $request)
    {
        $year = $request->input('year', now()->year);
        $balances = LeaveBalance::with(['employee.department', 'leaveType'])
            ->where('year', $year)->orderBy('employee_id')->paginate(20);
        $employees = Employee::where('employment_status', 'active')->orderBy('first_name')->get();
        $leaveTypes = LeaveType::all();
        $years = range(now()->year - 2, now()->year + 1);

        return view('admin.leave.balances', compact('balances', 'employees', 'leaveTypes', 'years', 'year'));
    }

    public function adjustBalance(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'year' => ['required', 'integer'],
            'credits' => ['required', 'numeric', 'min:0'],
            'used' => ['nullable', 'numeric', 'min:0'],
        ]);

        LeaveBalance::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'leave_type_id' => $data['leave_type_id'], 'year' => $data['year']],
            ['credits' => $data['credits'], 'used' => $data['used'] ?? 0]
        );

        AuditService::log('leave.balance_adjusted', null, $data);
        return back()->with('success', 'Leave balance updated.');
    }

    private function authorizeDecision(Request $request, LeaveRequest $leaveRequest): void
    {
        abort_unless($leaveRequest->status === 'pending', 422, 'Request already processed.');

        $user = $request->user();
        $leaveType = $leaveRequest->leaveType;

        // CEO-only leave types can only be decided by CEO
        if ($leaveType->requires_approval_ceo && !$user->isCeo()) {
            abort(403, 'This leave type requires CEO approval.');
        }

        // CEO can approve all; admin can approve non-CEO types
        abort_unless($user->isCeo() || $user->isAdmin(), 403);
    }

    private function countLeaveDays(Employee $employee, Carbon $start, Carbon $end): float
    {
        $days = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            // skip rest days and holidays
            $isRest = app(\App\Services\AttendanceService::class)->isRestDay($employee, $d);
            $isHoliday = Holiday::findForDate($d) !== null;
            if (!$isRest && !$isHoliday) {
                $days += 1;
            }
        }
        return $days;
    }

    private function updateBalance(LeaveRequest $req, string $mode): void
    {
        $balance = LeaveBalance::firstOrCreate(
            [
                'employee_id' => $req->employee_id,
                'leave_type_id' => $req->leave_type_id,
                'year' => $req->start_date->year,
            ],
            ['credits' => $req->leaveType->annual_credits, 'used' => 0]
        );
        $balance->increment('used', $req->days);
    }

    private function notifyEmployee(LeaveRequest $req, string $status): void
    {
        $user = $req->employee->user;
        if ($user) {
            $user->notify(new \App\Notifications\LeaveStatusNotification($req, $status));
        }
    }
}
