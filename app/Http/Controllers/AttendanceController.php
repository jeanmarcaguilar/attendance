<?php

namespace App\Http\Controllers;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Services\AttendanceProcessingService;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = AttendanceRecord::with(['employee.department', 'employee.position'])->latest('work_date');

        if ($request->filled('date')) {
            $query->where('work_date', $request->date);
        } elseif ($request->filled('month')) {
            $query->whereYear('work_date', substr($request->month, 0, 4))
                ->whereMonth('work_date', substr($request->month, 5, 2));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('department_id')) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->department_id));
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->whereHas('employee', fn ($q) => $q->where('first_name', 'like', "%$s%")
                ->orWhere('last_name', 'like', "%$s%")->orWhere('employee_no', 'like', "%$s%"));
        }

        $records = $query->paginate(20)->withQueryString();
        $departments = Department::orderBy('name')->get();

        return view('admin.attendance.index', compact('records', 'departments'));
    }

    public function show(AttendanceRecord $attendanceRecord)
    {
        $attendanceRecord->load(['employee.department', 'employee.position', 'employee.workSchedule', 'events', 'adjustments.adjustedBy']);
        $schedule = app(\App\Services\AttendanceService::class)
            ->scheduleFor($attendanceRecord->employee, $attendanceRecord->work_date);
        return view('admin.attendance.show', compact('attendanceRecord', 'schedule'));
    }

    /**
     * Correct an attendance record — mandatory reason, full audit trail.
     */
    public function adjust(Request $request, AttendanceRecord $attendanceRecord, AttendanceProcessingService $processor)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isCeo(), 403);

        $data = $request->validate([
            'time_in' => ['nullable', 'date_format:H:i'],
            'time_out' => ['nullable', 'date_format:H:i', 'after:time_in'],
            'status' => ['required', 'in:'.implode(',', \App\Models\AttendanceRecord::STATUSES)],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        DB::transaction(function () use ($attendanceRecord, $data, $request) {
            $old = $attendanceRecord->only(['time_in', 'time_out', 'status', 'late_minutes', 'undertime_minutes', 'working_hours']);

            $attendanceRecord->update([
                'time_in' => $data['time_in'] ?? $attendanceRecord->time_in,
                'time_out' => $data['time_out'] ?? $attendanceRecord->time_out,
                'status' => $data['status'],
                'notes' => trim(($attendanceRecord->notes ?? '').' | Correction: '.$data['reason']),
            ]);

            $attendanceRecord->adjustments()->create([
                'adjusted_by' => $request->user()->id,
                'old_values' => $old,
                'new_values' => $attendanceRecord->only(array_keys($old)),
                'reason' => $data['reason'],
            ]);

            AuditService::log('attendance.corrected', $attendanceRecord, $data, $old, $data['reason']);
        });

        return back()->with('success', 'Attendance record corrected and logged.');
    }

    public function events(Request $request)
    {
        $query = AttendanceEvent::with(['employee.department', 'qrCode'])->latest('scanned_at');
        if ($request->filled('date')) {
            $query->where('work_date', $request->date);
        }
        $events = $query->paginate(30)->withQueryString();
        return view('admin.attendance.events', compact('events'));
    }

    public function reprocess(Request $request, AttendanceProcessingService $processor)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isCeo(), 403);
        $date = $request->input('date') ? Carbon::parse($request->input('date')) : Carbon::today();
        $counts = $processor->processDate($date);
        AuditService::log('attendance.reprocessed', null, ['date' => $date->toDateString(), 'counts' => $counts]);
        return back()->with('success', "Reprocessed {$date->toDateString()}: ".json_encode($counts));
    }
}
