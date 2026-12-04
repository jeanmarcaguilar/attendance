<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports.index');
    }

    public function attendance(Request $request)
    {
        $query = AttendanceRecord::with(['employee.department', 'employee.position'])->latest('work_date');

        $start = $request->input('start_date', Carbon::today()->startOfMonth()->toDateString());
        $end = $request->input('end_date', Carbon::today()->toDateString());
        $query->whereBetween('work_date', [$start, $end]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('department_id')) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->department_id));
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $records = $query->paginate(25)->withQueryString();
        $departments = Department::orderBy('name')->get();
        $employees = Employee::orderBy('last_name')->get();

        return view('admin.reports.attendance', compact('records', 'departments', 'employees', 'start', 'end'));
    }

    public function attendanceExport(Request $request)
    {
        $start = $request->input('start_date', Carbon::today()->startOfMonth()->toDateString());
        $end = $request->input('end_date', Carbon::today()->toDateString());

        $records = AttendanceRecord::with('employee.department')
            ->whereBetween('work_date', [$start, $end])
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderBy('work_date')->get();

        return Excel::download(new class($records) implements FromCollection, WithHeadings {
            public function __construct(private $records) {}
            public function collection() { return $this->records; }
            public function headings(): array {
                return ['Date', 'Employee No', 'Name', 'Department', 'Status', 'Time In', 'Time Out', 'Late (min)', 'Undertime (min)', 'Hours'];
            }
        }, 'attendance-report.xlsx');
    }

    public function leaveReport(Request $request)
    {
        $requests = LeaveRequest::with(['employee.department', 'leaveType'])->latest()->paginate(20);
        return view('admin.reports.leave', compact('requests'));
    }

    public function overtimeReport(Request $request)
    {
        $requests = OvertimeRequest::with(['employee.department'])->latest()->paginate(20);
        return view('admin.reports.overtime', compact('requests'));
    }

    public function payrollSummary(Request $request)
    {
        $periods = \App\Models\PayrollPeriod::withCount('records')->latest()->get();
        return view('admin.reports.payroll-summary', compact('periods'));
    }

    public function payrollDetail(\App\Models\PayrollPeriod $payrollPeriod)
    {
        $payrollPeriod->load(['records.employee.department']);
        return view('admin.reports.payroll-detail', compact('payrollPeriod'));
    }

    public function payrollExport(\App\Models\PayrollPeriod $payrollPeriod)
    {
        $records = PayrollRecord::with('employee.department')
            ->where('payroll_period_id', $payrollPeriod->id)->get();

        return Excel::download(new class($records, $payrollPeriod) implements FromCollection, WithHeadings {
            public function __construct(private $records, private $period) {}
            public function collection() { return $this->records; }
            public function headings(): array {
                return ['Employee No', 'Name', 'Department', 'Basic', 'Gross', 'SSS', 'PhilHealth', 'Pag-IBIG', 'Tax', 'Total Deductions', 'Net Salary'];
            }
        }, 'payroll-'.$payrollPeriod->name.'.xlsx');
    }
}
