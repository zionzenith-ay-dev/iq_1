<?php
/**
 * IQSkool — feature switches with dependencies and early access (sys_feature_switches).
 * Falls back to config/features.php defaults when the database is unavailable.
 * Spec: docs/release-management.md §3
 */
declare(strict_types=1);

function feature_on(string $code, ?string $orgId = null): bool
{
    static $rows = null;
    if ($rows === null) {
        $rows = [];
        if (db_available()) {
            try {
                foreach (db_all('SELECT code, enabled, depends_on, early_access_org_ids FROM sys_feature_switches') as $r) {
                    $rows[$r['code']] = $r;
                }
            } catch (Throwable $e) {
                app_log('warning', 'feature_switches_unavailable', ['message' => $e->getMessage()]);
            }
        }
    }
    if (!isset($rows[$code])) {
        return (bool) (config('features')[$code] ?? false);
    }
    $row = $rows[$code];
    $on = (bool) $row['enabled'] || ($orgId !== null && in_array($orgId, json_decode($row['early_access_org_ids'], true) ?: [], true));
    foreach (json_decode($row['depends_on'], true) ?: [] as $dep) {
        $on = $on && feature_on($dep, $orgId);
    }
    return $on;
}
