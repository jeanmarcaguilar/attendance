<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_no', 'first_name', 'middle_name', 'last_name', 'email', 'phone',
        'address', 'photo_path', 'department_id', 'position_id', 'user_id',
        'employment_type', 'hire_date', 'employment_status', 'salary_type',
        'salary_rate', 'daily_rate', 'work_schedule_id',
        'emergency_contact_name', 'emergency_contact_phone',
        'sss_number', 'philhealth_number', 'pagibig_number', 'tin',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'salary_rate' => 'decimal:2',
            'daily_rate' => 'decimal:2',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->middle_name} {$this->last_name}");
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr($this->first_name, 0, 1).substr($this->last_name, 0, 1));
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(EmployeeQrCode::class);
    }

    public function activeQrCode(): HasOne
    {
        return $this->hasOne(EmployeeQrCode::class)->where('is_active', true)->latest();
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function attendanceEvents(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function salaryComponents(): HasMany
    {
        return $this->hasMany(SalaryComponent::class);
    }

    public function scheduleAssignments(): HasMany
    {
        return $this->hasMany(EmployeeSchedule::class);
    }

    public function isActive(): bool
    {
        return $this->employment_status === 'active';
    }
}
