<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'employee_id', 'work_date', 'status', 'time_in', 'time_out',
        'late_minutes', 'undertime_minutes', 'working_hours', 'overtime_hours',
        'night_diff_minutes', 'is_processed', 'notes', 'processed_by', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'is_processed' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    public const STATUSES = [
        'present', 'late', 'absent', 'half_day', 'undertime',
        'on_leave', 'holiday', 'rest_day', 'missing_time_out', 'pending_verification',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(AttendanceAdjustment::class);
    }

    public function isAbsent(): bool
    {
        return $this->status === 'absent';
    }
}
