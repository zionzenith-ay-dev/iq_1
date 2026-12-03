<?php
/**
 * IQSkool — Kuda Business API adapter for educator payouts, used when PAYOUT_PROVIDER=kuda: escrow money is swept from
 * the Paystack balance to a Kuda business account and payouts leave from there (cheaper transfers, a real bank account
 * with statements, and a separate "escrow" sub-account). Only what payouts need: resolve a beneficiary, send a transfer,
 * check its status (TSQ). Requests are made from the server only; keys come from the environment.
 * Kuda's API uses a service-type envelope; confirm field names against docs.kuda.com for your API version before going
 * live — this adapter is written to the v2 envelope and is exercised in mock mode on local machines.
 * Spec: docs/paystack-integration.md §9
 */
declare(strict_types=1);

/** live | mock | off */
function kuda_mode(): string
{
    if ((string) config('payments.kuda.api_key') !== '' && (string) config('payments.kuda.email') !== '') {
        return 'live';
    }
    return env('APP_ENV', 'production') === 'local' ? 'mock' : 'off';
}

/** Call a Kuda service (POST with serviceType + requestRef + data). Throws on any failure. */
function kuda_request(string $serviceType, array $data): array
{
    static $token = null;
    $base = rtrim((string) config('payments.kuda.base_url'), '/');
    $post = function (string $url, array $body, array $headers): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body), CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers)]);
        $res = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($status < 200 || $status >= 300 || !is_string($res)) {
            app_log('error', 'kuda_request_failed', ['status' => $status]);
            throw new RuntimeException('kuda_unavailable');
        }
        return ['raw' => $res, 'json' => json_decode($res, true)];
    };
    if ($token === null) {
        $r = $post($base . '/Account/GetToken', ['email' => config('payments.kuda.email'), 'apiKey' => config('payments.kuda.api_key')], []);
        $token = trim((string) (is_string($r['json']) ? $r['json'] : $r['raw']), "\" \n");
    }
    $r = $post($base, ['serviceType' => $serviceType, 'requestRef' => bin2hex(random_bytes(10)), 'data' => $data], ['Authorization: Bearer ' . $token]);
    $j = is_array($r['json']) ? $r['json'] : [];
    if (empty($j['status'])) {
        throw new RuntimeException('kuda_' . preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($j['message'] ?? 'failed'))));
    }
    return (array) ($j['data'] ?? []);
}

/** Resolve a beneficiary (NAME_ENQUIRY): returns the account name. */
function kuda_resolve_account(string $accountNumber, string $bankCode, string $mockName = ''): string
{
    if (kuda_mode() !== 'live') {   // test mode: the account belongs to the person adding it
        return $mockName !== '' ? strtoupper($mockName) : 'DEMO ACCOUNT ' . substr($accountNumber, -4);
    }
    $d = kuda_request('NAME_ENQUIRY', ['beneficiaryAccountNumber' => $accountNumber, 'beneficiaryBankCode' => $bankCode, 'isRequestFromVirtualAccount' => false]);
    return (string) ($d['beneficiaryName'] ?? '');
}

/**
 * Send one transfer from the main Kuda account (SINGLE_FUND_TRANSFER). Kuda needs the beneficiary's account number at
 * send time, so the caller passes it from the tutor's freshly re-entered or provider-held details. Returns [status, ref].
 * @return array{0:string, 1:string}
 */
function kuda_transfer(string $accountNumber, string $bankCode, string $name, int $amountMinor, string $reference, string $narration): array
{
    if (kuda_mode() !== 'live') {
        return ['success', 'KUDA-mock-' . substr(hash('sha256', $reference), 0, 12)];
    }
    $d = kuda_request('SINGLE_FUND_TRANSFER', ['ClientAccountNumber' => config('payments.kuda.account_number'), 'beneficiarybankCode' => $bankCode,
        'beneficiaryAccount' => $accountNumber, 'beneficiaryName' => $name, 'amount' => $amountMinor, 'narration' => mb_substr($narration, 0, 60),
        'nameEnquirySessionID' => '', 'trackingReference' => $reference, 'senderName' => 'IQSkool']);
    return ['pending', (string) ($d['transactionReference'] ?? $reference)];
}

/** Transaction status query for a transfer we sent: success | pending | failed. */
function kuda_transfer_status(string $reference): string
{
    if (kuda_mode() !== 'live') {
        return 'success';
    }
    $d = kuda_request('TRANSACTION_STATUS_QUERY', ['isThirdPartyBankTransfer' => true, 'transactionRequestReference' => $reference]);
    return !empty($d['status']) ? 'success' : (isset($d['status']) ? 'failed' : 'pending');
}
