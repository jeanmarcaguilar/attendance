<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkSchedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'code', 'start_time', 'end_time', 'break_start', 'break_end',
        'break_minutes', 'grace_period_minutes', 'absence_cutoff',
        'working_days', 'is_overnight', 'shift_type', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'working_days' => 'array',
            'is_overnight' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeSchedule::class);
    }

    public function scheduledMinutes(): int
    {
        $start = \Carbon\Carbon::parse($this->start_time);
        $end = \Carbon\Carbon::parse($this->end_time);
        if ($this->is_overnight || $end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }
        return max(0, $start->diffInMinutes($end) - (int) $this->break_minutes);
    }

    public function isWorkingDay(\Carbon\Carbon $date): bool
    {
        $days = $this->working_days;
        if (empty($days)) {
            return true;
        }
        // ISO day of week 1=Mon..7=Sun
        return in_array($date->dayOfWeekIso, array_map('intval', $days));
    }
}
