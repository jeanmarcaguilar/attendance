<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent daily attendance evaluator.
 * Safe to run repeatedly (scheduler); never creates duplicate records.
 */
class AttendanceProcessingService
{
    public function __construct(private AttendanceService $attendance) {}

    /**
     * Evaluate all active employees for a given date (default: today).
     * Returns counts of statuses set.
     */
    public function processDate(Carbon $date): array
    {
        $date = $date->copy()->startOfDay();
        $counts = [];

        Employee::where('employment_status', 'active')
            ->with(['workSchedule', 'scheduleAssignments.workSchedule'])
            ->chunk(100, function ($employees) use ($date, &$counts) {
                foreach ($employees as $employee) {
                    $status = $this->evaluate($employee, $date);
                    $counts[$status] = ($counts[$status] ?? 0) + 1;
                }
            });

        return $counts;
    }

    public function evaluate(Employee $employee, Carbon $date): string
    {
        $dateStr = $date->toDateString();
        $now = Carbon::now();

        return DB::transaction(function () use ($employee, $date, $dateStr, $now) {
            $record = AttendanceRecord::where('employee_id', $employee->id)
                ->where('work_date', $dateStr)
                ->lockForUpdate()
                ->first();

            $schedule = $this->attendance->scheduleFor($employee, $date);

            // 1. Holiday
            $holiday = Holiday::findForDate($date);
            if ($holiday) {
                $this->upsert($record, $employee->id, $dateStr, 'holiday', $now);
                return 'holiday';
            }

            // 2. Rest day
            if ($this->attendance->isRestDay($employee, $date)) {
                $this->upsert($record, $employee->id, $dateStr, 'rest_day', $now);
                return 'rest_day';
            }

            // 3. Approved leave
            if ($this->attendance->hasApprovedLeave($employee, $date)) {
                $this->upsert($record, $employee->id, $dateStr, 'on_leave', $now);
                return 'on_leave';
            }

            $record = $record ?? AttendanceRecord::where('employee_id', $employee->id)
                ->where('work_date', $dateStr)->first();

            // Existing events may exist even without a record row? Events always link a record,
            // but guard anyway by checking events table.
            $hasTimeInEvent = \App\Models\AttendanceEvent::where('employee_id', $employee->id)
                ->where('work_date', $dateStr)->where('event_type', 'time_in')->exists();
            $hasTimeOutEvent = \App\Models\AttendanceEvent::where('employee_id', $employee->id)
                ->where('work_date', $dateStr)->where('event_type', 'time_out')->exists();

            if (!$record) {
                // No attendance activity at all
                $cutoff = $this->absenceCutoff($schedule, $date);
                if ($now->lt($cutoff)) {
                    // Too early to mark absent; mark pending
                    $this->upsert(null, $employee->id, $dateStr, 'pending_verification', $now);
                    return 'pending_verification';
                }
                $this->upsert(null, $employee->id, $dateStr, 'absent', $now);
                return 'absent';
            }

            // Record exists
            if ($hasTimeInEvent && !$hasTimeOutEvent) {
                // Missing time-out: only flag after scheduled end + grace
                $endPlusGrace = $this->missingTimeOutAfter($schedule, $date);
                if ($now->gte($endPlusGrace)) {
                    if ($record->status !== 'missing_time_out') {
                        $record->update(['status' => 'missing_time_out', 'is_processed' => true, 'processed_at' => $now]);
                    }
                    return 'missing_time_out';
                }
                // Still within shift
                if (!in_array($record->status, ['late', 'undertime'])) {
                    $record->update(['status' => 'present', 'is_processed' => true, 'processed_at' => $now]);
                }
                return $record->status;
            }

            if ($hasTimeInEvent && $hasTimeOutEvent) {
                // Completed day: keep computed status (present/late/undertime/half_day)
                $status = $this->finalizeWorkedDay($record, $schedule);
                $record->update(['status' => $status, 'is_processed' => true, 'processed_at' => $now]);
                return $status;
            }

            // Record exists but no time-in event (e.g., pre-created) -> treat as no-show
            $cutoff = $this->absenceCutoff($schedule, $date);
            if ($now->gte($cutoff)) {
                $record->update(['status' => 'absent', 'is_processed' => true, 'processed_at' => $now]);
                return 'absent';
            }
            return 'pending_verification';
        });
    }

    private function finalizeWorkedDay(AttendanceRecord $record, $schedule): string
    {
        $status = 'present';
        if ($record->late_minutes > 0) {
            $status = 'late';
        }
        if ($record->undertime_minutes > 0 && $status === 'present') {
            $status = 'undertime';
        }
        // Half day heuristic: worked < 50% of scheduled minutes
        if ($schedule && $record->working_hours > 0) {
            $schedHours = $schedule->scheduledMinutes() / 60;
            if ($schedHours > 0 && $record->working_hours < $schedHours * 0.5) {
                $status = 'half_day';
            }
        }
        return $status;
    }

    private function upsert(?AttendanceRecord $record, int $employeeId, string $dateStr, string $status, Carbon $now): void
    {
        if ($record) {
            if ($record->status !== $status || !$record->is_processed) {
                $record->update(['status' => $status, 'is_processed' => true, 'processed_at' => $now]);
            }
            return;
        }

        AttendanceRecord::firstOrCreate(
            ['employee_id' => $employeeId, 'work_date' => $dateStr],
            ['status' => $status, 'is_processed' => true, 'processed_at' => $now]
        );
    }

    private function absenceCutoff($schedule, Carbon $date): Carbon
    {
        if ($schedule && $schedule->absence_cutoff) {
            return Carbon::parse($date->toDateString().' '.$schedule->absence_cutoff);
        }
        if ($schedule) {
            // Default: scheduled start + 2 hours
            return Carbon::parse($date->toDateString().' '.$schedule->start_time)->addHours(2);
        }
        return $date->copy()->setTime(10, 0); // 10:00 AM default
    }

    private function missingTimeOutAfter($schedule, Carbon $date): Carbon
    {
        if ($schedule) {
            $end = Carbon::parse($date->toDateString().' '.$schedule->end_time);
            if ($schedule->is_overnight || $end->lte(Carbon::parse($date->toDateString().' '.$schedule->start_time))) {
                $end->addDay();
            }
            return $end->addMinutes($schedule->grace_period_minutes);
        }
        return $date->copy()->setTime(18, 0);
    }
}
