<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRecord extends Model
{
    protected $fillable = [
        'payroll_period_id', 'employee_id', 'basic_salary', 'regular_earnings',
        'overtime_earnings', 'holiday_earnings', 'allowances', 'bonuses',
        'gross_earnings', 'absence_deductions', 'late_deductions',
        'undertime_deductions', 'other_deductions', 'sss_contribution',
        'philhealth_contribution', 'pagibig_contribution', 'withholding_tax',
        'total_deductions', 'net_salary', 'details', 'payment_status',
    ];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }
}
