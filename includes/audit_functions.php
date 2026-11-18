<?php
/**
 * IQSkool — append-only audit log (aud_audit_log). The app's DB user has INSERT/SELECT only.
 * Spec: docs/DATABASE.md §5.14 · docs/security.md
 */
declare(strict_types=1);

function audit(string $action, string $actorType = 'system', ?string $actorId = null, ?string $targetType = null,
               ?string $targetId = null, array $details = [], ?string $orgId = null): void
{
    try {
        db_exec('INSERT INTO aud_audit_log (id, actor_type, actor_id, org_id, action, target_type, target_id, ip_hash, request_id, details)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [uuid7(), $actorType, $actorId, $orgId, $action, $targetType, $targetId,
             PHP_SAPI === 'cli' ? null : client_ip_hash(), request_id(), json_encode($details)]);
    } catch (Throwable $e) {
        app_log('error', 'audit_failed', ['action' => $action, 'message' => $e->getMessage()]);
    }
}
