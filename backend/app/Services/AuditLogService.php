<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function log(
        ?int $userId,
        string $action,
        Model $entity,
        ?array $before = null,
        ?array $after = null
    ): AuditLog {
        return AuditLog::create([
            'user_id'     => $userId,
            'action'      => $action,
            'entity_type' => class_basename($entity),
            'entity_id'   => $entity->getKey(),
            'before'      => $before,
            'after'       => $after,
            'created_at'  => now(),
        ]);
    }
}
