<?php
declare(strict_types=1);

/** Writes an immutable record of every important action. */
final class Audit
{
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, array $details = [], ?array $actor = null, ?string $usernameOverride = null): void
    {
        $actor ??= Auth::user();
        try {
            Db::insert('audit_logs', [
                'user_id'     => $actor['id'] ?? null,
                'username'    => $actor['username'] ?? $usernameOverride,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'details'     => $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'ip_address'  => Http::ip(),
                'created_at'  => Db::now(),
            ]);
        } catch (Throwable $e) {
            // Logging must never break the user's action.
            error_log('Audit failure: ' . $e->getMessage());
        }
    }

    /** Computes a field-by-field "old -> new" list for edits. */
    public static function diff(array $old, array $new): array
    {
        $changes = [];
        foreach ($new as $k => $v) {
            if (array_key_exists($k, $old) && (string) ($old[$k] ?? '') !== (string) ($v ?? '')) {
                $changes[$k] = [$old[$k], $v];
            }
        }
        return $changes;
    }
}
