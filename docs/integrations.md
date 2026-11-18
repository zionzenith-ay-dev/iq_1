# IQSkool — Integrations

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: every external system, how we connect, and its fallback. Related: [API.md](./API.md) · [api-guide.md](./api-guide.md) · `config/`

| Integration | Purpose | How | Fallback | Phase |
|---|---|---|---|---|
| **Paystack** | Cards, transfer, USSD (NG/GH/KE) | Server-side initialise + verify; signed webhooks; adapter `includes/payments/paystack_functions.php` | Flutterwave | 0 |
| **Flutterwave** | Mobile money, wider Africa | Same adapter pattern | Paystack | 2 |
| **Stripe** | Diaspora (GBP, USD, EUR) | Checkout + webhooks | — | 3 |
| **Termii** | SMS OTP and alerts | HTTP API, delivery webhooks | WhatsApp, email | 0 |
| **WhatsApp Business API** | Parent reports, OTP | Approved templates, webhooks | SMS, email | 1 |
| **Email (SMTP / SES / Postmark)** | Transactional email | PHPMailer; SPF, DKIM, DMARC | Secondary provider | 0 |
| **Web push (FCM)** | PWA notifications | VAPID keys | In-app | 1 |
| **Google / Apple sign-in** | Adult sign-in | OIDC with PKCE | Password, OTP | 0 |
| **School SSO (Google Workspace, Microsoft)** | Teacher and 13+ learner sign-in | OIDC; SAML for large groups later | Password | 2 |
| **Rostering** | Class lists | CSV import first; OneRoster 1.2 API | CSV | 1 / 3 |
| **LMS** | Launch IQSkool from Moodle, Google Classroom | LTI 1.3 | Links | 3 |
| **Calendars** | Assignment and session dates | iCal feeds | — | 3 |
| **Video sessions** | EdNet tutor sessions | Self-hosted LiveKit (open source) | Phone call | 4 |
| **Object storage + CDN** | Media, files | S3/R2 + Cloudflare | — | 0 |
| **Self-hosted AI** | All AI features | Internal gateway (no external AI) | Pre-authored content | 2 |
| **Background checks** | Tutor verification | Provider per country | Manual review | 4 |

**Rules:** every provider sits behind an adapter in `includes/`; keys only in environment variables; webhooks verified and stored raw before processing; each integration has a runbook entry and an outage banner.
