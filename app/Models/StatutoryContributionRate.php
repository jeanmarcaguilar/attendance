<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatutoryContributionRate extends Model
{
    protected $fillable = ['type', 'config', 'effective_from', 'effective_to', 'is_active'];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public static function activeFor(string $type, \Carbon\Carbon $date): ?self
    {
        return static::where('type', $type)
            ->where('is_active', true)
            ->where('effective_from', '<=', $date->toDateString())
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date->toDateString());
            })
            ->orderByDesc('effective_from')
            ->first();
    }
}
