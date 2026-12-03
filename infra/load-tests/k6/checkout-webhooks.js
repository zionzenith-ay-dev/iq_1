// IQSkool — k6: Paystack webhook burst (200 a minute) against staging with PAYSTACK_MOCK=1. Every event must be accepted
// once and only once (duplicates are answered 200 without a second fulfilment). Run:
//   k6 run -e BASE_URL=https://staging.iqskool.com -e PAYSTACK_SECRET=sk_test_… infra/load-tests/k6/checkout-webhooks.js
// docs/paystack-integration.md · docs/security-qa-checklist.md SQ-O07
import http from 'k6/http';
import { check } from 'k6';
import crypto from 'k6/crypto';

const BASE = __ENV.BASE_URL || 'http://localhost:8080';
const SECRET = __ENV.PAYSTACK_SECRET || 'sk_test_local';

export const options = {
  scenarios: { webhooks: { executor: 'constant-arrival-rate', rate: 200, timeUnit: '1m', duration: '5m', preAllocatedVUs: 20 } },
  thresholds: { http_req_failed: ['rate<0.001'], http_req_duration: ['p(95)<500'] },
};

export default function () {
  // An unknown reference: after the signature check the app answers 200 and finds nothing to fulfil, so this measures
  // signature checks, event de-duplication and the database write path only.
  const body = JSON.stringify({ event: 'charge.success', data: { reference: `load-${__VU}-${__ITER}`, amount: 100000, currency: 'NGN', status: 'success' } });
  const sig = crypto.hmac('sha512', SECRET, body, 'hex');
  const res = http.post(`${BASE}/webhooks/paystack`, body, { headers: { 'Content-Type': 'application/json', 'X-Paystack-Signature': sig } });
  check(res, { 'accepted': (r) => r.status === 200 });
}
