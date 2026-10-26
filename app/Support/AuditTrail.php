<?php

namespace App\Support;

use App\Models\AuditLog;

/**
 * Pencatat riwayat konfigurasi admin ke tabel audit_logs (PBI 5, kriteria #4).
 * Kalau modul audit PBI 33-C sudah jadi, cukup ganti isi method record() ini.
 */
class AuditTrail
{
    public static function record(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $old = null,
        ?array $new = null,
    ): void {
        $request = request();

        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }
}
