<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeQrCode extends Model
{
    protected $fillable = ['employee_id', 'token', 'is_active', 'revoked_at', 'last_used_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'revoked_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payload(): string
    {
        return 'ATTENDFLOW:'.$this->token;
    }
}
