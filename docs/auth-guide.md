# IQSkool — Authentication Guide

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: how people sign up, sign in and stay safe. Related: [API.md §3](./API.md) · [roles.md](./roles.md) · [safeguarding-and-child-safety.md](./safeguarding-and-child-safety.md) · `includes/auth_functions.php`

## 1. Flows

| Who | Sign-up | Sign-in | Pages |
|---|---|---|---|
| Guardian | Email + password or phone OTP (SMS/WhatsApp); verify | Password, email code or phone OTP; optional 2FA | `/register`, `/verify-email`, `/verify-phone`, `/login` |
| Teacher | Same as guardian; school invite optional | Same | Same |
| School admin | Register + school verification by staff; **2FA required** | Password + 2FA | `/register`, `/2fa` |
| Learner 5–12 | Created by guardian (`/children/add`) or school roster | Profile picker + PIN or picture password on a **trusted device**; or class code + picture password | `/child-login`, `/class-login` |
| Learner 13–18 | Created by guardian/school, or self-register with consent rules | Username + password, or school SSO | `/login` |
| Staff | Created by admin | SSO + hardware-key 2FA, IP allow-list | `/login` (staff) |
| Partner system | Client credentials issued by staff | OAuth2 client credentials → partner token | `/api/partner/v1/oauth-token` |

## 2. Passwords and secrets

`password_hash($p, PASSWORD_ARGON2ID)`; minimum 10 characters, checked against a common-password list; PINs (4–6 digits) and picture sequences hashed the same way; reset links single-use, 30 minutes.

## 3. Sessions

PHP sessions in Redis; cookie `__Host-iqs`, `Secure`, `HttpOnly`, `SameSite=Lax`; ID regenerated on sign-in and role change; idle timeout 30 min (staff), 12 h (learners), 30 days with "remember me" (adults); sessions listed and revocable in `/account/security` and `/parent/devices`.

## 4. Trusted devices

A guardian marks a device as trusted (`acc_devices`, 180-day cookie). Only trusted devices show the child profile picker. Guardians can revoke any device.

## 5. Two-factor

TOTP for adults (optional, required for school admins and staff); WebAuthn for staff; backup codes shown once.

## 6. Lockout and rate limits

5 wrong PINs → profile locked 15 min and guardian notified; 10 wrong passwords per 15 min per account → temporary lock; auth endpoints 20 requests per IP per 15 min; Cloudflare Turnstile on adult sign-up.

## 7. Social sign-in

Google and Apple for adults (OIDC with PKCE). Never for learners under 13.

## 8. Auth API for the Android wrapper

`POST /api/v1/auth/login` → session; `POST /api/v1/auth/app-tokens` → opaque app token (adults only, 90 days, hashed in `acc_api_tokens`). No child self-registration through the API.

## 9. Audit

Sign-ins, failed sign-ins, password/2FA changes, device trust, consent changes and impersonation are written to `aud_audit_log`.

## 10. Not built yet

Everything above is planned for step 0.7 ([a0_dev.md](./a0_dev.md)); school SSO in step 2.5; staff WebAuthn in step 0.10.
