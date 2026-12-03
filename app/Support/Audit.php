<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

class Audit
{
    // Catat aksi penting petugas/admin (siapa, apa, kapan, IP, sebelum/sesudah)
    public static function log(string $action, string $entity, ?int $entityId = null, ?array $before = null, ?array $after = null): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => auth()->id(),
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'before' => $before ? json_encode($before) : null,
            'after' => $after ? json_encode($after) : null,
            'ip' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}