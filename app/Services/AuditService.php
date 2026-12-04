<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    public static function log(string $action, ?Model $auditable = null, array $new = [], array $old = [], ?string $reason = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => $auditable ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'new_values' => $new ?: null,
            'old_values' => $old ?: null,
            'reason' => $reason,
            'ip_address' => request()->ip(),
        ]);
    }
}
