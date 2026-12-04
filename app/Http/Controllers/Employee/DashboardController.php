<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'No employee profile linked to this account.');

        $employee->load(['department', 'position', 'workSchedule', 'activeQrCode']);
        $today = Carbon::today();

        $todayRecord = AttendanceRecord::where('employee_id', $employee->id)
            ->where('work_date', $today)->first();

        $monthStart = $today->copy()->startOfMonth();
        $monthRecords = AttendanceRecord::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$monthStart, $today])->get();

        $summary = [
            'present' => $monthRecords->whereIn('status', ['present', 'late', 'undertime', 'half_day'])->count(),
            'absent' => $monthRecords->where('status', 'absent')->count(),
            'late' => $monthRecords->where('status', 'late')->count(),
            'leave' => $monthRecords->where('status', 'on_leave')->count(),
            'hours' => round((float) $monthRecords->sum('working_hours'), 1),
        ];

        $balances = LeaveBalance::where('employee_id', $employee->id)
            ->where('year', $today->year)->with('leaveType')->get();

        $leaveRequests = LeaveRequest::where('employee_id', $employee->id)
            ->latest()->limit(5)->with('leaveType')->get();

        $latestPayslip = PayrollRecord::where('employee_id', $employee->id)
            ->whereHas('period', fn ($q) => $q->whereIn('status', ['approved', 'released', 'locked']))
            ->with('period')->latest('id')->first();

        // Calendar data for current month
        $calendar = [];
        for ($d = $monthStart->copy(); $d->lte($today->copy()->endOfMonth()); $d->addDay()) {
            $rec = $monthRecords->firstWhere('work_date', $d->toDateString());
            $calendar[$d->toDateString()] = $rec?->status;
        }

        return view('employee.dashboard', compact(
            'employee', 'today', 'todayRecord', 'summary', 'balances',
            'leaveRequests', 'latestPayslip', 'calendar'
        ));
    }
}
