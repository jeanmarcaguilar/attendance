<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Holiday extends Model
{
    protected $fillable = ['name', 'date', 'type', 'is_recurring', 'is_paid', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_recurring' => 'boolean',
            'is_paid' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function isHolidayOn(\Carbon\Carbon $date): bool
    {
        if (!$this->is_active) {
            return false;
        }
        if ($this->date->isSameDay($date)) {
            return true;
        }
        if ($this->is_recurring) {
            return $this->date->month === $date->month && $this->date->day === $date->day;
        }
        return false;
    }

    public static function findForDate(\Carbon\Carbon $date): ?self
    {
        return static::where('is_active', true)->get()
            ->first(fn ($h) => $h->isHolidayOn($date));
    }
}
