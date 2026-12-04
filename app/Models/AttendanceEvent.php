<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEvent extends Model
{
    protected $fillable = [
        'attendance_record_id', 'employee_id', 'work_date', 'event_type',
        'scanned_at', 'employee_qr_code_id', 'kiosk_device_id',
        'ip_address', 'user_agent', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'scanned_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(EmployeeQrCode::class, 'employee_qr_code_id');
    }
}
