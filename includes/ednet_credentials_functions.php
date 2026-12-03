<?php
/**
 * IQSkool — verifiable certificates (EdNet courses now; Olympiad certificates use ol_results codes).
 * Each credential is a JSON payload signed with Ed25519 (libsodium). The signing key is derived from APP_KEY, so
 * every server with the same APP_KEY can verify; rotating APP_KEY means re-signing (key_id records the key).
 * Anyone can check a code at /verify-certificate. Spec: docs/ARCHITECTURE.md §8.6 (credentials) · docs/security.md
 */
declare(strict_types=1);

const CRED_KEY_ID = 'iqskool-ednet-1';

/** Ed25519 key pair derived from APP_KEY (never stored). */
function cred_keypair(): string
{
    static $kp = null;
    return $kp ??= sodium_crypto_sign_seed_keypair(sodium_crypto_generichash(auth_secret_key() . '|ednet-credentials', '', SODIUM_CRYPTO_SIGN_SEEDBYTES));
}

function cred_public_key_b64(): string
{
    return base64_encode(sodium_crypto_sign_publickey(cred_keypair()));
}

/**
 * Canonical JSON so signatures are stable: keys sorted at every level, because MySQL's JSON type stores objects in
 * its own key order. $legacy sorts only the top level (certificates signed before December 2026).
 */
function cred_canonical(array $payload, bool $legacy = false): string
{
    if ($legacy) {
        ksort($payload);
        return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $sort = static function (mixed $v) use (&$sort): mixed {
        if (!is_array($v)) {
            return $v;
        }
        if (!array_is_list($v)) {
            ksort($v);
        }
        return array_map($sort, $v);
    };
    return json_encode($sort($payload), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/** Issue (or return the existing) credential for a definition and holder. Returns the verification code. */
function cred_issue(string $definitionCode, string $userId, string $holderName, array $details): string
{
    $def = db_one('SELECT * FROM en_credential_definitions WHERE code = ?', [$definitionCode]);
    if ($def === null) {
        throw new RuntimeException("Unknown credential definition $definitionCode");
    }
    $existing = db_one('SELECT verification_code FROM en_credentials WHERE definition_id = ? AND educator_id = ? AND revoked_at IS NULL', [$def['id'], $userId]);
    if ($existing !== null) {
        return $existing['verification_code'];
    }
    $code = 'IQS-' . substr(totp_base32_encode(random_bytes(5)), 0, 4) . '-' . substr(totp_base32_encode(random_bytes(5)), 0, 4);
    $issued = gmdate('Y-m-d\TH:i:s\Z');
    $payload = ['type' => 'IQSkoolCertificate', 'code' => $code, 'credential' => $definitionCode,
                'title' => json_decode((string) $def['title'], true)['en'] ?? $definitionCode, 'holder' => $holderName,
                'issued_at' => $issued, 'issuer' => 'IQSkool EdNet', 'details' => $details];
    $sig = sodium_crypto_sign_detached(cred_canonical($payload), sodium_crypto_sign_secretkey(cred_keypair()));
    db_exec('INSERT INTO en_credentials (id, definition_id, educator_id, issued_at, verification_code, signed_payload) VALUES (?, ?, ?, CURRENT_TIMESTAMP(3), ?, ?)',
        [uuid7(), $def['id'], $userId, $code, json_encode(['payload' => $payload, 'alg' => 'Ed25519', 'key_id' => CRED_KEY_ID, 'signature' => base64_encode($sig)])]);
    audit('credential.issued', 'system', null, 'user', $userId, ['credential' => $definitionCode, 'code' => $code]);
    return $code;
}

/**
 * Look up and verify a certificate code (IQS-… EdNet, OL-… Olympiad).
 * @return array{valid:bool, kind?:string, reason?:string, title?:string, holder?:string, issued_at?:string, details?:array}|null  null = not found
 */
function cred_verify(string $code): ?array
{
    $code = strtoupper(trim($code));
    if (str_starts_with($code, 'OL-')) {
        $r = olympiad_certificate($code);
        return $r === null ? null : ['valid' => true, 'kind' => 'olympiad', 'title' => $r['name'], 'holder' => strtok((string) $r['display_name'], ' '),
            'issued_at' => $r['starts_at'], 'details' => ['award' => $r['award'], 'score' => $r['score'], 'max_score' => $r['max_score'],
            'rank' => $r['rank_position'], 'participants' => $r['participants'], 'subject' => $r['subject']]];
    }
    if (!preg_match('/^IQS-[A-Z2-7]{4}-[A-Z2-7]{4}$/', $code)) {
        return null;
    }
    $row = db_one('SELECT * FROM en_credentials WHERE verification_code = ?', [$code]);
    if ($row === null) {
        return null;
    }
    $doc = json_decode((string) $row['signed_payload'], true);
    $sigOk = false;
    if (is_array($doc) && ($doc['key_id'] ?? '') === CRED_KEY_ID && is_array($doc['payload'] ?? null)) {
        $sig = (string) base64_decode((string) ($doc['signature'] ?? ''));
        $pk = sodium_crypto_sign_publickey(cred_keypair());
        $sigOk = strlen($sig) === SODIUM_CRYPTO_SIGN_BYTES
            && (sodium_crypto_sign_verify_detached($sig, cred_canonical($doc['payload']), $pk)
                || sodium_crypto_sign_verify_detached($sig, cred_canonical($doc['payload'], true), $pk));
    }
    $p = $doc['payload'] ?? [];
    $out = ['valid' => $sigOk && $row['revoked_at'] === null && ($row['expires_at'] === null || strtotime($row['expires_at'] . ' UTC') > time()),
            'kind' => 'ednet', 'title' => $p['title'] ?? '', 'holder' => $p['holder'] ?? '', 'issued_at' => $p['issued_at'] ?? $row['issued_at'], 'details' => $p['details'] ?? []];
    if (!$sigOk) {
        $out['reason'] = 'signature';
    } elseif ($row['revoked_at'] !== null) {
        $out['reason'] = 'revoked';
    } elseif (!$out['valid']) {
        $out['reason'] = 'expired';
    }
    return $out;
}

/** A user's certificates, newest first. */
function cred_for_user(string $userId): array
{
    return db_all("SELECT c.verification_code, c.issued_at, c.revoked_at, JSON_VALUE(d.title, '$.en') AS title,
                          JSON_VALUE(c.signed_payload, '$.payload.details.cpd_hours') AS hours, JSON_VALUE(c.signed_payload, '$.payload.details.course_slug') AS course_slug
                   FROM en_credentials c JOIN en_credential_definitions d ON d.id = c.definition_id WHERE c.educator_id = ? ORDER BY c.issued_at DESC", [$userId]);
}
