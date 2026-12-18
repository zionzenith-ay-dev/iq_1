<?php
/**
 * IQSkool — Flutterwave adapter: start a hosted payment, verify it by our reference, check webhook signatures.
 * Flutterwave amounts are in major units (naira), so they are converted from and to kobo here. Used when
 * PAYMENT_PROVIDER=flutterwave and FLUTTERWAVE_SECRET is set (no mock: without a key the adapter is off).
 * Flutterwave docs: POST /v3/payments, GET /v3/transactions/verify_by_reference?tx_ref=, webhooks carry a
 * "verif-hash" header equal to the secret hash set in the dashboard.
 * Step 2.5 · docs/billing.md §6 · ADR-002
 */
declare(strict_types=1);

/** live | off */
function flutterwave_mode(): string
{
    return (string) config('payments.flutterwave.secret') !== '' ? 'live' : 'off';
}

function flutterwave_request(string $method, string $path, ?array $body = null): array
{
    $ch = curl_init(config('payments.flutterwave.base_url') . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . config('payments.flutterwave.secret'), 'Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_CUSTOMREQUEST => $method]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = is_string($res) ? json_decode($res, true) : null;
    if ($status < 200 || $status >= 300 || !is_array($data) || ($data['status'] ?? '') !== 'success') {
        app_log('error', 'flutterwave_request_failed', ['path' => strtok($path, '?'), 'status' => $status]);
        throw new RuntimeException('flutterwave_unavailable');
    }
    return $data['data'] ?? [];
}

/** Kobo → naira as Flutterwave expects (two decimals). */
function flutterwave_amount(int $minor): float
{
    return round($minor / 100, 2);
}

/** Start a payment; returns the hosted payment link. */
function flutterwave_initialize(array $invoice, string $email, string $callbackUrl): string
{
    $data = flutterwave_request('POST', '/v3/payments', [
        'tx_ref' => $invoice['checkout_ref'], 'amount' => flutterwave_amount((int) $invoice['total_minor']), 'currency' => $invoice['currency'],
        'redirect_url' => $callbackUrl, 'customer' => ['email' => $email], 'payment_options' => 'card,banktransfer,ussd',
        'customizations' => ['title' => 'IQSkool', 'description' => 'Invoice ' . $invoice['number']],
        'meta' => ['invoice_number' => $invoice['number']],
    ]);
    $link = (string) ($data['link'] ?? '');
    if (!str_starts_with($link, 'https://')) {
        throw new RuntimeException('flutterwave_bad_response');
    }
    return $link;
}

/** Map Flutterwave's transaction status to the shared vocabulary (success | failed | pending). */
function flutterwave_status(string $status): string
{
    return match (strtolower($status)) {
        'successful' => 'success',
        'failed', 'cancelled' => 'failed',
        default => 'pending',
    };
}

/**
 * The transaction's real state, by our reference.
 * @return array{status:string, amount:int, currency:string, channel:?string, id:string}
 */
function flutterwave_verify(string $reference): array
{
    $d = flutterwave_request('GET', '/v3/transactions/verify_by_reference?tx_ref=' . rawurlencode($reference));
    return ['status' => flutterwave_status((string) ($d['status'] ?? '')), 'amount' => (int) round(((float) ($d['amount'] ?? 0)) * 100),
            'currency' => (string) ($d['currency'] ?? ''), 'channel' => $d['payment_type'] ?? null, 'id' => (string) ($d['id'] ?? '')];
}

/** Webhook check: the verif-hash header must equal the secret hash configured in the Flutterwave dashboard. */
function flutterwave_signature_valid(string $header, ?string $hash = null): bool
{
    $hash ??= (string) config('payments.flutterwave.webhook_hash');
    return $hash !== '' && $header !== '' && hash_equals($hash, $header);
}

/** Refund all or part of a transaction (POST /v3/transactions/:id/refund, amount in naira). */
function flutterwave_refund(string $reference, int $amountMinor): string
{
    $tx = flutterwave_verify($reference);
    $data = flutterwave_request('POST', '/v3/transactions/' . rawurlencode($tx['id']) . '/refund', ['amount' => flutterwave_amount($amountMinor)]);
    return (string) ($data['id'] ?? $reference);
}
