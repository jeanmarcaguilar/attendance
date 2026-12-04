<?php

namespace App\Services;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmployeeQrCode;
use App\Models\Holiday;
use App\Models\KioskDevice;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class AttendanceService
{
    public function __construct(private QRCodeService $qr) {}

    /**
     * Resolve the schedule that applies to an employee on a given date.
     * Falls back to employee's default work_schedule_id.
     */
    public function scheduleFor(Employee $employee, Carbon $date): ?WorkSchedule
    {
        $assignment = $employee->scheduleAssignments()
            ->where('effective_from', '<=', $date->toDateString())
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date->toDateString());
            })
            ->latest('effective_from')
            ->first();

        if ($assignment) {
            return $assignment->workSchedule;
        }

        return $employee->workSchedule;
    }

    /**
     * Process a QR scan: determines time-in or time-out.
     * Returns [AttendanceRecord, string event_type, array context] or throws.
     */
    public function processScan(string $token, ?KioskDevice $kiosk = null): array
    {
        $qr = $this->qr->findByToken($token);

        if (!$qr || !$qr->is_active || $qr->revoked_at) {
            throw new \DomainException('Invalid or revoked QR code.');
        }

        $employee = $qr->employee;
        if (!$employee || !$employee->isActive()) {
            throw new \DomainException('Employee account is inactive.');
        }

        $now = Carbon::now();
        $workDate = $this->resolveWorkDate($now, $this->scheduleFor($employee, $now));

        return DB::transaction(function () use ($qr, $employee, $now, $workDate, $kiosk) {
            // Lock today's record row to prevent race conditions
            $record = AttendanceRecord::where('employee_id', $employee->id)
                ->whereDate('work_date', $workDate->toDateString())
                ->lockForUpdate()
                ->first();

            if (!$record) {
                $record = AttendanceRecord::create([
                    'employee_id' => $employee->id,
                    'work_date' => $workDate->toDateString(),
                    'status' => 'present',
                ]);
            }

            $hasTimeIn = $record->time_in !== null;
            $hasTimeOut = $record->time_out !== null;

            if (!$hasTimeIn) {
                return $this->doTimeIn($record, $qr, $employee, $now, $workDate, $kiosk);
            }

            if ($hasTimeIn && !$hasTimeOut) {
                return $this->doTimeOut($record, $qr, $employee, $now, $workDate, $kiosk);
            }

            // Both events exist -> check if a second shift / next-day applies
            if ($workDate->isToday() && $record->time_out && $record->time_out < $now->format('H:i:s')) {
                // Already completed today
                throw new \DomainException('Attendance for today is already completed (time-in and time-out recorded).');
            }

            throw new \DomainException('Duplicate scan: attendance already recorded for this period.');
        });
    }

    private function doTimeIn(AttendanceRecord $record, EmployeeQrCode $qr, Employee $employee, Carbon $now, Carbon $workDate, ?KioskDevice $kiosk): array
    {
        $schedule = $this->scheduleFor($employee, $workDate);
        $timeIn = $now->format('H:i:s');

        $record->update(['time_in' => $timeIn, 'status' => 'present']);

        $lateMinutes = 0;
        if ($schedule) {
            $scheduledStart = Carbon::parse($workDate->toDateString().' '.$schedule->start_time);
            $graceEnd = $scheduledStart->copy()->addMinutes($schedule->grace_period_minutes);
            if ($now->gt($graceEnd)) {
                $lateMinutes = $now->diffInMinutes($scheduledStart, false) > 0
                    ? max(0, $now->diffInMinutes($graceEnd))
                    : 0;
            }
            if ($lateMinutes > 0) {
                $record->update(['late_minutes' => $lateMinutes, 'status' => 'late']);
            }
        }

        $this->logEvent($record, $qr, $employee, $now, $workDate, 'time_in', $kiosk);
        $qr->update(['last_used_at' => $now]);

        return [$record->fresh(), 'time_in', [
            'late_minutes' => $lateMinutes,
            'schedule' => $schedule?->name,
        ]];
    }

    private function doTimeOut(AttendanceRecord $record, EmployeeQrCode $qr, Employee $employee, Carbon $now, Carbon $workDate, ?KioskDevice $kiosk): array
    {
        $schedule = $this->scheduleFor($employee, $workDate);
        $record->update(['time_out' => $now->format('H:i:s')]);

        // Calculate working hours minus break
        $timeIn = Carbon::parse($workDate->toDateString().' '.$record->time_in);
        $workingMinutes = $now->diffInMinutes($timeIn, false);
        $breakMinutes = $schedule?->break_minutes ?? 60;
        $workedMinutes = max(0, $workingMinutes - $breakMinutes);

        $undertime = 0;
        if ($schedule && !$schedule->is_overnight) {
            $schedEnd = Carbon::parse($workDate->toDateString().' '.$schedule->end_time);
            $graceStart = $schedEnd->copy()->subMinutes($schedule->grace_period_minutes);
            if ($now->lt($graceStart)) {
                $undertime = $now->diffInMinutes($graceStart);
                $record->update(['undertime_minutes' => $undertime]);
                if ($record->status !== 'late') {
                    $record->update(['status' => 'undertime']);
                }
            }
        }

        $record->update(['working_hours' => round($workedMinutes / 60, 2)]);

        // Approved overtime hours for this date (verified only)
        $otHours = (float) OvertimeRequest::where('employee_id', $employee->id)
            ->where('work_date', $workDate->toDateString())
            ->where('status', 'verified')
            ->sum('hours');
        if ($otHours > 0) {
            $record->update(['overtime_hours' => $otHours]);
        }

        // Night differential 10pm-6am
        $nightMinutes = $this->nightDiffMinutes($timeIn, $now);
        if ($nightMinutes > 0) {
            $record->update(['night_diff_minutes' => $nightMinutes]);
        }

        $this->logEvent($record, $qr, $employee, $now, $workDate, 'time_out', $kiosk);
        $qr->update(['last_used_at' => $now]);

        return [$record->fresh(), 'time_out', [
            'working_hours' => round($workedMinutes / 60, 2),
            'undertime_minutes' => $undertime,
        ]];
    }

    private function nightDiffMinutes(Carbon $start, Carbon $end): int
    {
        $minutes = 0;
        $cursor = $start->copy();
        while ($cursor->lt($end)) {
            $hour = $cursor->hour;
            if ($hour >= 22 || $hour < 6) {
                $minutes++;
            }
            $cursor->addMinute();
        }
        return $minutes;
    }

    private function logEvent(AttendanceRecord $record, EmployeeQrCode $qr, Employee $employee, Carbon $now, Carbon $workDate, string $type, ?KioskDevice $kiosk): void
    {
        AttendanceEvent::create([
            'attendance_record_id' => $record->id,
            'employee_id' => $employee->id,
            'work_date' => $workDate->toDateString(),
            'event_type' => $type,
            'scanned_at' => $now,
            'employee_qr_code_id' => $qr->id,
            'kiosk_device_id' => $kiosk?->id,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 250),
        ]);

        $kiosk?->update(['last_seen_at' => $now]);
    }

    /** Determine the logical work date for a scan (handles overnight shifts). */
    private function resolveWorkDate(Carbon $now, ?WorkSchedule $schedule): Carbon
    {
        if ($schedule && $schedule->is_overnight) {
            // If before noon and overnight shift, attribute to yesterday
            if ($now->hour < 12) {
                $yesterday = $now->copy()->subDay();
                $yStart = Carbon::parse($yesterday->toDateString().' '.$schedule->start_time);
                if ($now->diffInHours($yStart) <= 16) {
                    return $yesterday;
                }
            }
        }
        return $now->copy()->startOfDay();
    }

    public function hasApprovedLeave(Employee $employee, Carbon $date): ?LeaveRequest
    {
        return LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where('start_date', '<=', $date->toDateString())
            ->where('end_date', '>=', $date->toDateString())
            ->first();
    }

    public function isRestDay(Employee $employee, Carbon $date): bool
    {
        $schedule = $this->scheduleFor($employee, $date);
        if (!$schedule) {
            // Default Mon-Fri working
            return in_array($date->dayOfWeekIso, [6, 7]);
        }
        return !$schedule->isWorkingDay($date);
    }
}
