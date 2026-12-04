<?php

namespace App\Http\Controllers\Ceo;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();

        $activeEmployees = Employee::where('employment_status', 'active');
        $totalEmployees = (clone $activeEmployees)->count();

        $todayRecords = AttendanceRecord::where('work_date', $today)->get();
        $presentToday = $todayRecords->whereIn('status', ['present', 'late', 'undertime', 'half_day'])->count();
        $absentToday = $todayRecords->where('status', 'absent')->count();
        $lateToday = $todayRecords->where('status', 'late')->count();
        $onLeaveToday = LeaveRequest::where('status', 'approved')
            ->where('start_date', '<=', $today)->where('end_date', '>=', $today)->count();

        $attendancePct = $totalEmployees > 0 ? round($presentToday / $totalEmployees * 100, 1) : 0;

        $pendingPayroll = PayrollPeriod::where('status', 'pending_approval')->get();
        $monthlyPayroll = PayrollRecord::whereHas('period', fn ($q) => $q->where('status', 'approved')->orWhere('status', 'released')->orWhere('status', 'locked'))
            ->whereHas('period', fn ($q) => $q->whereBetween('start_date', [$monthStart, $today]))
            ->sum('net_salary');

        // Monthly attendance trend (last 6 months)
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $today->copy()->subMonths($i);
            $records = AttendanceRecord::whereBetween('work_date', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()])->get();
            $worked = $records->whereIn('status', ['present', 'late', 'undertime', 'half_day'])->count();
            $absent = $records->where('status', 'absent')->count();
            $trend[] = [
                'label' => $m->format('M'),
                'present' => $worked,
                'absent' => $absent,
            ];
        }

        // Department comparison
        $deptStats = Department::withCount([
            'employees as total' => fn ($q) => $q->where('employment_status', 'active'),
        ])->get()->map(function ($d) use ($todayRecords) {
            $deptEmpIds = Employee::where('department_id', $d->id)->where('employment_status', 'active')->pluck('id');
            $present = $todayRecords->whereIn('employee_id', $deptEmpIds)
                ->whereIn('status', ['present', 'late', 'undertime', 'half_day'])->count();
            $total = $deptEmpIds->count();
            return [
                'name' => $d->name,
                'total' => $total,
                'present' => $present,
                'pct' => $total > 0 ? round($present / $total * 100) : 0,
            ];
        })->sortByDesc('pct')->values();

        // Payroll expense trend (last 6 months)
        $payrollTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $today->copy()->subMonths($i);
            $sum = PayrollRecord::whereHas('period', fn ($q) => $q
                ->whereBetween('start_date', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()])
                ->whereIn('status', ['approved', 'released', 'locked']))
                ->sum('net_salary');
            $payrollTrend[] = ['label' => $m->format('M'), 'amount' => (float) $sum];
        }

        $recentActivity = \App\Models\AuditLog::with('user')->latest()->limit(10)->get();

        return view('ceo.dashboard', compact(
            'totalEmployees', 'totalEmployees', 'presentToday', 'absentToday', 'lateToday',
            'onLeaveToday', 'attendancePct', 'monthlyPayroll', 'pendingPayroll',
            'trend', 'deptStats', 'payrollTrend', 'recentActivity', 'today'
        ));
    }
}
