<?php
/**
 * IQSkool — Stripe adapter (international card payments, step 3.5): a hosted Checkout Session, verification through
 * the PaymentIntent that carries our reference in its metadata, webhook signature checks (Stripe-Signature, HMAC-SHA256
 * of "timestamp.body", 5-minute tolerance) and refunds. Amounts are in the currency's minor unit. Used when
 * PAYMENT_PROVIDER=stripe and STRIPE_SECRET is set; off otherwise. Requests are form-encoded, as Stripe's API expects.
 * Step 3.5 · docs/billing.md §6 · ADR-002
 */
declare(strict_types=1);

const STRIPE_SIGNATURE_TOLERANCE = 300;

/** live | off */
function stripe_mode(): string
{
    return (string) config('payments.stripe.secret') !== '' ? 'live' : 'off';
}

function stripe_request(string $method, string $path, array $form = []): array
{
    $url = config('payments.stripe.base_url') . $path . ($method === 'GET' && $form !== [] ? '?' . http_build_query($form) : '');
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . config('payments.stripe.secret'), 'Stripe-Version: ' . config('payments.stripe.api_version')],
        CURLOPT_CUSTOMREQUEST => $method]);
    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
    }
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = is_string($res) ? json_decode($res, true) : null;
    if ($status < 200 || $status >= 300 || !is_array($data)) {
        app_log('error', 'stripe_request_failed', ['path' => $path, 'status' => $status]);
        throw new RuntimeException('stripe_unavailable');
    }
    return $data;
}

/** The Checkout Session form for an invoice (one line for the whole invoice; our reference on the PaymentIntent). */
function stripe_session_form(array $invoice, string $email, string $callbackUrl): array
{
    return [
        'mode' => 'payment', 'customer_email' => $email, 'client_reference_id' => $invoice['checkout_ref'],
        'success_url' => $callbackUrl . (str_contains($callbackUrl, '?') ? '&' : '?') . 'reference=' . rawurlencode($invoice['checkout_ref']),
        'cancel_url' => url('/account/billing'),
        'line_items' => [['quantity' => 1, 'price_data' => ['currency' => strtolower($invoice['currency']), 'unit_amount' => (int) $invoice['total_minor'],
            'product_data' => ['name' => 'IQSkool invoice ' . $invoice['number']]]]],
        'payment_intent_data' => ['metadata' => ['reference' => $invoice['checkout_ref'], 'invoice_number' => $invoice['number']]],
        'metadata' => ['reference' => $invoice['checkout_ref']],
    ];
}

/** Start a payment; returns the Checkout URL. */
function stripe_initialize(array $invoice, string $email, string $callbackUrl): string
{
    $s = stripe_request('POST', '/v1/checkout/sessions', stripe_session_form($invoice, $email, $callbackUrl));
    $link = (string) ($s['url'] ?? '');
    if (!str_starts_with($link, 'https://')) {
        throw new RuntimeException('stripe_bad_response');
    }
    return $link;
}

/** Map a PaymentIntent status to the shared vocabulary (success | failed | pending). */
function stripe_status(string $status): string
{
    return match ($status) {
        'succeeded' => 'success',
        'canceled' => 'failed',
        default => 'pending',
    };
}

/**
 * The payment's real state, found by our reference in the PaymentIntent metadata.
 * @return array{status:string, amount:int, currency:string, channel:?string, id:string}
 */
function stripe_verify(string $reference): array
{
    if (!preg_match('/^[A-Za-z0-9_-]{1,100}$/', $reference)) {
        return ['status' => 'failed', 'amount' => 0, 'currency' => '', 'channel' => null, 'id' => ''];
    }
    $found = stripe_request('GET', '/v1/payment_intents/search', ['query' => "metadata['reference']:'$reference'", 'limit' => 1]);
    $pi = $found['data'][0] ?? null;
    if ($pi === null) {
        return ['status' => 'pending', 'amount' => 0, 'currency' => '', 'channel' => null, 'id' => ''];
    }
    return ['status' => stripe_status((string) $pi['status']), 'amount' => (int) ($pi['amount_received'] ?? $pi['amount'] ?? 0),
            'currency' => strtoupper((string) ($pi['currency'] ?? '')), 'channel' => $pi['payment_method_types'][0] ?? 'card', 'id' => (string) $pi['id']];
}

/** Webhook check: Stripe-Signature "t=…,v1=…"; v1 is HMAC-SHA256 of "t.body" with the endpoint secret. */
function stripe_signature_valid(string $rawBody, string $header, ?int $now = null, ?string $secret = null): bool
{
    $secret ??= (string) config('payments.stripe.webhook_secret');
    if ($secret === '' || $header === '') {
        return false;
    }
    $t = null;
    $sigs = [];
    foreach (explode(',', $header) as $part) {
        [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($k === 't' && ctype_digit($v)) {
            $t = (int) $v;
        } elseif ($k === 'v1') {
            $sigs[] = $v;
        }
    }
    if ($t === null || abs(($now ?? time()) - $t) > STRIPE_SIGNATURE_TOLERANCE) {
        return false;
    }
    $expected = hash_hmac('sha256', $t . '.' . $rawBody, $secret);
    foreach ($sigs as $s) {
        if (hash_equals($expected, $s)) {
            return true;
        }
    }
    return false;
}

/** Refund all or part of a payment (POST /v1/refunds). */
function stripe_refund(string $reference, int $amountMinor): string
{
    $pi = stripe_verify($reference);
    $r = stripe_request('POST', '/v1/refunds', ['payment_intent' => $pi['id'], 'amount' => $amountMinor]);
    return (string) ($r['id'] ?? $reference);
}
