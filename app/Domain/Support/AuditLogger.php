<?php

namespace App\Domain\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * Catat aktivitas penting ke audit_logs (append-only dari sisi aplikasi).
     *
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public static function log(
        string $action,
        string $entityType,
        int|string|null $entityId = null,
        ?array $old = null,
        ?array $new = null,
        ?string $description = null,
    ): AuditLog {
        return AuditLog::create([
            'employee_id' => Auth::user()?->employee_id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $old,
            'new_values' => $new,
            'description' => $description,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $old
     */
    public static function logModel(string $action, Model $model, ?array $old = null, ?string $description = null): AuditLog
    {
        return static::log(
            action: $action,
            entityType: class_basename($model),
            entityId: $model->getKey(),
            old: $old,
            new: $model->getAttributes(),
            description: $description,
        );
    }
}
