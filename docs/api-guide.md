# IQSkool — API Developer Guide

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current (Partner API ships in phase 3)
> Purpose: how developers, schools and partners use the IQSkool API. Reference: [API.md](./API.md) · contract: [openapi.yaml](./openapi.yaml)

## 1. Concepts

| Concept | Meaning |
|---|---|
| Organisation | A household, school, club or tutor org; every school token is scoped to one |
| Learner | A child profile; partners see **pseudonymous IDs** unless the school has consent to share names |
| Scope | What a token may do: `roster:read`, `roster:write`, `results:read`, `webhooks:manage` |
| Idempotency key | A UUID you send on writes so retries never double-apply |

## 2. Quick start (school partner)

1. A school admin requests partner access; IQSkool staff issue a **client ID and secret**.
2. Get a token:

```bash
curl -s -X POST https://iqskool.com/api/partner/v1/oauth-token -d grant_type=client_credentials -d client_id=$CLIENT_ID -d client_secret=$CLIENT_SECRET
```

3. Call an endpoint:

```bash
curl -s https://iqskool.com/api/partner/v1/results?class_id=cls_01J... -H "Authorization: Bearer $TOKEN"
```

## 3. Authentication

Web pages use the session cookie + CSRF header. Partners use OAuth2 client credentials (1-hour tokens). Adults can create app tokens (90 days) in `/account/api-tokens`. Tokens are shown once and stored hashed.

## 4. Conventions

JSON, `camelCase` fields, prefixed IDs (`lrn_`, `cls_`), RFC 3339 UTC dates, money as `{amountMinor, currency, formatted}`, cursor pagination (`limit`, `cursor`, `nextCursor`), `Idempotency-Key` on writes, `ETag`/`If-Match` on contended updates. Errors are RFC 9457 problem+json with a stable `code` (see [API.md §6](./API.md)).

## 5. Rate limits

Partner API: 600 requests/minute per client. Headers `RateLimit-Limit`, `RateLimit-Remaining`, `RateLimit-Reset`; on `429` wait for `Retry-After`.

## 6. Webhooks

Register endpoints at `POST /api/partner/v1/webhook-endpoints`. Events: `assignment.completed`, `mock.completed`, `contest.result.published`, `roster.sync.completed`, `subscription.updated`, `ednet.appraisal.signed_off`, `ednet.credential.issued`, `ednet.course.completed`.

Verify every delivery:

```php
<?php
$payload = file_get_contents('php://input');
$ts  = $_SERVER['HTTP_IQS_TIMESTAMP'] ?? '';
$sig = $_SERVER['HTTP_IQS_SIGNATURE'] ?? '';                 // "v1=<hex>"
$expected = 'v1=' . hash_hmac('sha256', $ts . '.' . $payload, getenv('IQS_WEBHOOK_SECRET'));
if (!hash_equals($expected, $sig) || abs(time() - (int) $ts) > 300) { http_response_code(400); exit; }
```

```javascript
import crypto from 'node:crypto';
const expected = 'v1=' + crypto.createHmac('sha256', secret).update(`${ts}.${rawBody}`).digest('hex');
const ok = crypto.timingSafeEqual(Buffer.from(expected), Buffer.from(sig));
```

```python
import hmac, hashlib
expected = "v1=" + hmac.new(secret.encode(), f"{ts}.{raw_body}".encode(), hashlib.sha256).hexdigest()
ok = hmac.compare_digest(expected, sig)
```

Deliveries retry with back-off for 72 hours; replay from the developer portal.

## 7. Recipes

| Goal | Calls |
|---|---|
| Sync a class roster | `POST /oneroster/...` (OneRoster 1.2) → wait for `roster.sync.completed` |
| Pull mock results nightly | `GET /results?since=…` with cursor pagination |
| Launch IQSkool from an LMS | LTI 1.3 launch at `/lti-launch` |

## 8. Security and business terms

Keep secrets server-side; rotate yearly or on staff changes; use HTTPS only. Partners sign a data-processing agreement; data is used only for the school's educational purpose; no resale; IQSkool may revoke access for misuse.

## 9. Roadmap and troubleshooting

Partner API phase 3 (step 3.5); public developer portal at `/developers`. Common errors: `401 auth.token_expired` (get a new token), `403 consent.required` (school lacks consent to share names), `409 idempotency.key_reused` (new key per distinct request), `429` (back off).
