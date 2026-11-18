<?php
/**
 * IQSkool — domain events via the transactional outbox (sys_outbox). Call emit_event() inside db_tx().
 * The outbox relay (services/workers/outbox_relay.php) delivers events to listeners at least once.
 * Spec: docs/events/README.md
 */
declare(strict_types=1);

function emit_event(string $type, string $aggregateType, string $aggregateId, array $data, ?string $orgId = null, int $version = 1): string
{
    $id = uuid7();
    db_exec('INSERT INTO sys_outbox (id, aggregate_type, aggregate_id, event_type, event_version, payload, org_id, request_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $aggregateType, $aggregateId, $type, $version, json_encode($data, JSON_UNESCAPED_UNICODE), $orgId, request_id()]);
    return $id;
}
