<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollPeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        $totalEmployees = Employee::where('employment_status', 'active')->count();
        $records = AttendanceRecord::where('work_date', $today)->get();
        $present = $records->whereIn('status', ['present', 'late', 'undertime', 'half_day'])->count();
        $absent = $records->where('status', 'absent')->count();
        $late = $records->where('status', 'late')->count();
        $missingOut = $records->where('status', 'missing_time_out')->count();
        $onLeave = LeaveRequest::where('status', 'approved')
            ->where('start_date', '<=', $today)->where('end_date', '>=', $today)->count();

        $pendingLeave = LeaveRequest::where('status', 'pending')->with('employee')->latest()->limit(6)->get();
        $pendingOt = OvertimeRequest::where('status', 'pending')->with('employee')->latest()->limit(6)->get();
        $pendingPayroll = PayrollPeriod::whereIn('status', ['draft', 'processing'])->count();
        $recentEvents = AttendanceEvent::with('employee.department')->latest('scanned_at')->limit(8)->get();

        return view('admin.dashboard', compact(
            'totalEmployees', 'present', 'absent', 'late', 'missingOut', 'onLeave',
            'pendingLeave', 'pendingOt', 'pendingPayroll', 'recentEvents', 'today'
        ));
    }
}
