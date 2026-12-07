<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Records security and compliance audit trail entries for sensitive medical actions.
 */
class AuditService
{
    public function log(
        string $action,
        string $auditableType,
        ?int $auditableId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        ?Request $request = null
    ): AuditLog {
        $user = $actor ?? auth()->user();
        $req = $request ?? request();

        return AuditLog::create([
            'clinic_id' => $user ? $user->clinic_id : 1,
            'user_id' => $user ? $user->id : null,
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req ? $req->ip() : null,
            'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);
    }
}
