<?php
/**
 * IQSkool — Paystack adapter: initialise a transaction, verify it, check webhook signatures. Amounts are in kobo.
 * Local machines without a key use a mock gateway (/dev/paystack) that records its outcome in bil_provider_events,
 * so the whole checkout runs end to end without real money.
 * Paystack docs: transaction/initialize, transaction/verify/:reference, webhooks signed with HMAC-SHA512 of the body.
 * Spec: docs/billing.md §6 · ADR-002
 */
declare(strict_types=1);

/** live | mock | off */
function paystack_mode(): string
{
    if ((string) config('payments.paystack.secret') !== '') {
        return 'live';
    }
    return config('payments.paystack.mock') ? 'mock' : 'off';
}

function paystack_request(string $method, string $path, ?array $body = null): array
{
    $ch = curl_init(config('payments.paystack.base_url') . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . config('payments.paystack.secret'), 'Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_CUSTOMREQUEST => $method]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = is_string($res) ? json_decode($res, true) : null;
    if ($status < 200 || $status >= 300 || !is_array($data) || empty($data['status'])) {
        app_log('error', 'paystack_request_failed', ['path' => preg_replace('#/verify/.*#', '/verify/…', $path), 'status' => $status]);
        throw new RuntimeException('paystack_unavailable');
    }
    return $data['data'] ?? [];
}

/** Start a payment; returns the URL to send the payer to. */
function paystack_initialize(array $invoice, string $email, string $callbackUrl): string
{
    if (paystack_mode() === 'mock') {
        return '/dev/paystack?reference=' . rawurlencode($invoice['checkout_ref']);
    }
    $data = paystack_request('POST', '/transaction/initialize', [
        'email' => $email, 'amount' => (int) $invoice['total_minor'], 'currency' => $invoice['currency'], 'reference' => $invoice['checkout_ref'],
        'callback_url' => $callbackUrl, 'channels' => config('payments.paystack.channels'),
        'metadata' => ['invoice_number' => $invoice['number'], 'cancel_action' => url('/account/billing')],
    ]);
    $urlOut = (string) ($data['authorization_url'] ?? '');
    if (!str_starts_with($urlOut, 'https://')) {
        throw new RuntimeException('paystack_bad_response');
    }
    return $urlOut;
}

/**
 * Ask Paystack (or the mock) for a transaction's real state. Never trust the browser's redirect alone.
 * @return array{status:string, amount:int, currency:string, channel:?string, id:string}
 */
function paystack_verify(string $reference): array
{
    if (paystack_mode() === 'mock') {
        $ev = db_one("SELECT payload FROM bil_provider_events WHERE provider = 'paystack_mock' AND provider_event_id = ?", [$reference]);
        $p = $ev ? json_decode((string) $ev['payload'], true) : null;
        return ['status' => $p['status'] ?? 'pending', 'amount' => (int) ($p['amount'] ?? 0), 'currency' => (string) ($p['currency'] ?? 'NGN'),
                'channel' => $p['channel'] ?? null, 'id' => 'mock_' . $reference];
    }
    $d = paystack_request('GET', '/transaction/verify/' . rawurlencode($reference));
    return ['status' => (string) ($d['status'] ?? 'failed'), 'amount' => (int) ($d['amount'] ?? 0), 'currency' => (string) ($d['currency'] ?? ''),
            'channel' => $d['channel'] ?? null, 'id' => (string) ($d['id'] ?? '')];
}

/** Webhook signature: HMAC-SHA512 of the raw body with the secret key, in the x-paystack-signature header. */
function paystack_signature_valid(string $rawBody, string $signature): bool
{
    $secret = (string) config('payments.paystack.secret');
    return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha512', $rawBody, $secret), $signature);
}

/** Local mock gateway: record the payer's choice so paystack_verify() can read it. */
function paystack_mock_record(string $reference, bool $success): void
{
    $inv = db_one('SELECT total_minor, currency FROM bil_invoices WHERE checkout_ref = ?', [$reference]);
    if ($inv === null || paystack_mode() !== 'mock') {
        return;
    }
    db_exec("INSERT INTO bil_provider_events (id, provider, provider_event_id, payload) VALUES (?, 'paystack_mock', ?, ?)
             ON DUPLICATE KEY UPDATE payload = VALUES(payload)",
        [uuid7(), $reference, json_encode(['status' => $success ? 'success' : 'failed', 'amount' => (int) $inv['total_minor'], 'currency' => $inv['currency'], 'channel' => 'card'])]);
}

/**
 * Refund all or part of a payment. Returns the provider's refund reference. In mock mode (local) nothing is sent.
 * Paystack: POST /refund {transaction, amount} — amount in kobo.
 */
function paystack_refund(string $reference, int $amountMinor): string
{
    if (paystack_mode() !== 'live') {
        return 'mock-refund-' . substr(bin2hex(random_bytes(6)), 0, 12);
    }
    $data = paystack_request('POST', '/refund', ['transaction' => $reference, 'amount' => $amountMinor]);
    return (string) ($data['id'] ?? $data['transaction']['reference'] ?? $reference);
}
