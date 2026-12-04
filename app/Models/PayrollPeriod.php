<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    protected $fillable = [
        'name', 'start_date', 'end_date', 'status', 'remarks',
        'created_by', 'submitted_by', 'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'submitted_at' => 'datetime',
        ];
    }

    public const STATUSES = ['draft', 'processing', 'pending_approval', 'approved', 'rejected', 'released', 'locked'];

    public function records(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(PayrollApproval::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'processing', 'rejected']);
    }

    public function totalNet(): float
    {
        return (float) $this->records()->sum('net_salary');
    }

    public function totalGross(): float
    {
        return (float) $this->records()->sum('gross_earnings');
    }
}
