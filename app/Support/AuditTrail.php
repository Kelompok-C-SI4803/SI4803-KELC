<?php

namespace App\Support;

use App\Models\AuditLog;

class AuditTrail
{
    private const SENSITIVE_KEYS = ['password', 'remember_token', 'token', 'nik'];

    public static function record(
        string $action,
        string $entityType,
        mixed ...$details,
    ): void {
        self::write($action, $entityType, ...$details);
    }

    private static function write(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $old = null,
        ?array $new = null,
    ): void {
        $request = request();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => self::redact($old),
            'new_values' => self::redact($new),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }

    private static function redact(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach (self::SENSITIVE_KEYS as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '[disembunyikan]';
            }
        }

        return $values;
    }
}
