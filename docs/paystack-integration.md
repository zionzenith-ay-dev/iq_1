# IQSkool — Paystack Integration Guide (Payments, Refunds, Escrow and Payouts)

Everything needed to run IQSkool's money on Paystack: taking payments, confirming them safely, refunds, disputes,
reconciliation, holding tutoring money in escrow until classes are delivered, and paying educators by bank transfer —
plus what to use when Paystack alone is not enough (Kuda Business, Flutterwave, a licensed escrow/trustee).

Code: `includes/payments/paystack_functions.php` · `includes/payments/kuda_functions.php` · `includes/billing_functions.php`
· `includes/escrow_functions.php` · `public/webhooks/paystack.php` · `config/payments.php`.
Related: [billing.md](billing.md) (prices, invoices, ledger) · [demo-accounts.md](demo-accounts.md) · [security.md](security.md).

> Paystack changes fees, limits and dashboard menus from time to time. The endpoints below are Paystack's public API
> (`https://api.paystack.co`); check [paystack.com/docs](https://paystack.com/docs/api/) and
> [paystack.com/pricing](https://paystack.com/pricing) before go-live, and confirm anything marked **(confirm)** with
> Paystack support.

---

## 1. How the money moves

```
Family ──card / bank / USSD / transfer──▶ Paystack checkout ──▶ IQSkool Paystack balance
                                                                 │
          plans, courses, eBooks ──────────── revenue:sales ◀────┤  (IQSkool's straight away)
          tutoring, eTutoring, mentoring ──── escrow:held  ◀─────┘  (held for the family)
                                                │
                     each class delivered ──────┼──▶ (after the dispute window) payable:tutors + revenue:sales (fee)
                     class not delivered ───────┴──▶ payable:refunds ──▶ refund to the family's card / account
                                                                  
payable:tutors ──(finance approves, a second person sends)──▶ Paystack Transfer (or Kuda / bank file) ──▶ educator's bank
```

| Flow | Who pays | Where it lands | When IQSkool may use it |
|---|---|---|---|
| Plans, courses, Resource Hub | Family / educator | `revenue:sales` | Immediately |
| eTutor referral share | (part of a plan) | `payable:tutors` | Paid in the next payout run |
| Live tutoring, eTutoring, mentoring | Family | `escrow:held` | Fee part only, as each class is delivered |
| Refunds | — | `payable:refunds` → card | After a second finance person approves |

Every movement is a balanced double entry in `bil_ledger_entries` (accounts above plus `cash:paystack`, `cash:kuda`,
`cash:bank`). Finance → **Escrow** and **Payouts** show the live balances.

## 2. Account, keys and modes

| Step | Where | Notes |
|---|---|---|
| 1. Create the business | dashboard.paystack.com | Registered business (CAC) for live payments; starter accounts have lower limits |
| 2. Complete compliance | Settings → Business / Compliance | Directors, BVN, address, bank account for settlements |
| 3. Copy keys | Settings → API Keys & Webhooks | `sk_test_…` / `pk_test_…` first; live keys after approval |
| 4. Set the webhook URL | Same page | `https://<your-domain>/webhooks/paystack` (test and live each have their own) |
| 5. Callback URL | Not needed in the dashboard | IQSkool sends `callback_url` per payment (`/checkout/return`) |
| 6. Transfers | Settings → Preferences / Transfers | Turn on transfers; decide on OTP (§8.2) |

Environment (never commit real keys — `.env` only):

| Variable | Meaning |
|---|---|
| `PAYSTACK_SECRET` | `sk_test_…` (test) or `sk_live_…` (real money). Empty on a laptop = local mock checkout `/dev/paystack` |
| `PAYSTACK_PUBLIC` | Public key (only needed for inline/popup checkout) |
| `PAYMENT_PROVIDER` | `paystack` (default), `flutterwave` or `stripe` for **new** payments |
| `PAYOUT_PROVIDER` | `paystack` (default), `kuda` or `manual` (§9) |
| `ESCROW_DISPUTE_HOURS` | How long a delivered class waits for the family before release (default 48) |
| `KUDA_EMAIL`, `KUDA_API_KEY`, `KUDA_ACCOUNT_NUMBER`, `KUDA_BASE_URL` | Only for `PAYOUT_PROVIDER=kuda` |

`paystack_mode()` returns `live` (a secret is set), `mock` (local, no secret) or `off`. Test keys behave exactly like live
ones with Paystack's test cards — use them on staging.

## 3. Taking a payment

1. **Quote and invoice (server).** `/checkout` shows the order; `POST /handlers/checkout-create` builds invoice lines with
   `billing_quote()`, creates `bil_invoices` (status `open`) and a `bil_payments` row (status `pending`) with a unique
   reference `checkout_ref`. A confirmed email is required (receipts and refunds go there).
2. **Initialise.** `POST /transaction/initialize` with `email`, `amount` (**kobo**, integer: ₦1 = 100), `reference`,
   `callback_url`, `channels` (`card, bank, ussd, bank_transfer`) and `metadata` (invoice number — never personal data
   about a child). The response `authorization_url` is where the payer goes.
3. **Pay.** The family pays on Paystack's hosted page (card, bank, USSD, transfer). IQSkool never sees card details
   (no PCI scope beyond SAQ-A).
4. **Return.** Paystack redirects to `/checkout/return?reference=…`. The page calls `billing_confirm()`.
5. **Verify — always.** `GET /transaction/verify/:reference`; only `status = success` with the **same amount and
   currency** as the invoice marks it paid. A mismatch is logged and audited (`billing.amount_mismatch`), never fulfilled.
6. **Fulfil once.** Inside one database transaction (`SELECT … FOR UPDATE` on the invoice): mark paid, fulfil each line
   (`billing_fulfil_line()` — plans, seats, courses, eBooks, tutoring/eTutoring/mentoring into escrow), write the ledger,
   then send the receipt. A second confirmation (webhook after redirect, or the reverse) returns `already_paid`.

Rules: amounts are integers in kobo end to end; references are generated server-side and unique; the browser is never
trusted for amount or status; prices come from the price book, not the form.

## 4. Webhooks

`POST /webhooks/paystack` (`public/webhooks/paystack.php`):

| Step | What it does |
|---|---|
| Signature | `x-paystack-signature` must equal `HMAC-SHA512(raw body, PAYSTACK_SECRET)` (constant-time compare). Otherwise 401 |
| Store once | The event is stored in `bil_provider_events` (unique per provider + event id): a replay is acknowledged and ignored |
| Answer fast | `200 ok` is sent before any work (`fastcgi_finish_request`), so Paystack does not retry a slow handler |
| `charge.success` | `billing_confirm(reference)` — which **re-verifies with the API**; the body alone is never trusted |
| `transfer.success` / `transfer.failed` / `transfer.reversed` | `payout_transfer_result(reference, …)`: payouts become **paid** (ledger: `payable:tutors` → `cash:paystack`) or **failed** (retried next run) |
| Anything else | Stored and marked handled (`ignored`) — useful for audit |

Recommended extras at go-live:

- **IP allow-list** at the web server for `/webhooks/paystack` with Paystack's published webhook IPs **(confirm the
  current list in the Paystack docs)**, in addition to the signature check.
- **Events worth adding later:** `refund.processed` / `refund.failed` (mark `bil_refunds` processed from Paystack's side),
  `charge.dispute.create` / `.remind` / `.resolve` (open a finance task, freeze the related escrow hold).
- **Retries:** Paystack retries failed deliveries for a period **(confirm)**; the daily reconciliation (§6) catches
  anything missed.

## 5. Refunds

| Step | Where |
|---|---|
| Request | Finance → **Orders** → invoice → amount + reason, or automatically by escrow (classes not delivered, disputes) — the family is the requester |
| Approve | Finance → **Refunds to approve** — a **different** person (two-person rule) |
| Send | `POST /refund {transaction: reference, amount: kobo}` (`paystack_refund()`); partial refunds allowed, up to what is still refundable |
| Book | Ledger: `cash:paystack` out, from `payable:refunds` first (money already owed back, e.g. escrow) then `revenue:sales` |
| Full refund of a purchase | Ends the access it bought and voids the invoice |
| Tell the family | In-app notification and receipt history |

Refunds are paid **from the Paystack balance**. Keep enough balance for them (see §9 on sweeping to Kuda: leave a
refund float in Paystack). Card refunds reach the customer in several working days, depending on the bank.

## 6. Reconciliation and settlements

| Job | Schedule | What it does |
|---|---|---|
| `scripts/reconcile-payments.php` | Daily | Re-verifies pending payments with Paystack (closed tabs, missed webhooks); lists money owed back |
| `scripts/escrow-run.php` | Nightly | Releases delivered classes after the dispute window; closes finished holds and refunds undelivered classes; checks Kuda transfers |
| `scripts/etutor-payouts.php` | 1st of the month | eTutor months: releases lessons delivered, refunds the rest |
| Settlement check | Weekly (finance) | `GET /settlement` (or the dashboard) against `cash:paystack` in the ledger |
| Balance check | Before each payout run | `GET /balance` — the transfer run needs enough balance |

Paystack settles collections to your bank on its schedule (typically next business day for Nigerian accounts). For
escrow and transfers the money must be **in the Paystack balance** when you pay out: either keep settlements in the
balance or top the balance up **(confirm the settlement and top-up options for your account with Paystack)**.

## 7. Disputes and chargebacks

Paystack emails and shows disputes in the dashboard (API: `GET /dispute`, `POST /dispute/:id/evidence`,
`PUT /dispute/:id/resolve`). For IQSkool:

1. Find the invoice by reference (Finance → Orders).
2. If it is tutoring/mentoring: **freeze** its escrow hold (Finance → Escrow) so nothing more is released.
3. Upload evidence: the invoice, the receipt email, session dates, the tutor's notes, the learner's activity.
4. Decide: accept (refund) or decline with evidence before Paystack's deadline.
5. Unfreeze or close the hold; note the outcome in the ticket.

Family-raised problems inside IQSkool (Payments held → **Raise a problem**) are handled the same way but without a
bank: Finance → Escrow → **Release to educator** or **Refund the family**.

## 8. Paying educators: Paystack Transfers

### 8.1 Endpoints used

| Call | Endpoint | IQSkool function |
|---|---|---|
| List banks | `GET /bank?country=nigeria&currency=NGN` | `paystack_banks()` |
| Name enquiry | `GET /bank/resolve?account_number=…&bank_code=…` | `paystack_resolve_account()` |
| Create recipient | `POST /transferrecipient {type: nuban, name, account_number, bank_code, currency: NGN}` | `paystack_create_recipient()` — the same account returns the existing recipient |
| Send | `POST /transfer {source: balance, amount, recipient, reference, reason}` | `paystack_transfer()` |
| Finalise (OTP on) | `POST /transfer/finalize_transfer {transfer_code, otp}` | Done in the dashboard when OTP is on |
| Bulk | `POST /transfer/bulk {source: balance, transfers: [{amount, recipient, reference}]}` | Needs OTP off; not needed below ~100 educators per run |
| Verify | `GET /transfer/verify/:reference` | For support questions |
| Balance | `GET /balance` | `paystack_balance()` |

### 8.2 OTP

With **OTP on** (Paystack's default), every API transfer returns status `otp` and waits for the business owner's code
— safe, but someone must finalise each one in the dashboard. For automatic payouts, disable it:
`POST /transfer/disable_otp` (Paystack sends the owner a code), then `POST /transfer/disable_otp_finalize {otp}`.
IQSkool keeps the human control inside the app instead: **approve** and **send** must be done by two different people.

### 8.3 IQSkool's payout flow

1. **Earned.** Escrow releases (one per delivered class), eTutor months and royalties create `en_payouts` rows
   (`pending`).
2. **Bank details.** Educators save their account at Tutor → **Payouts → Where we pay you**: the bank confirms the name
   (name enquiry), IQSkool creates the transfer recipient and stores the recipient code, bank, name, last 4 digits and
   the account number **encrypted** (libsodium, `APP_KEY`). A confirmed email is required.
   - **Identity check (KYC, §8a).** Before the first payout the educator submits their legal name, date of birth, ID
     and a photo of it; finance verifies it. The bank account name must match the legal name.
3. **Approve.** Finance → Payouts → **Approve** (pending and previously failed, up to the current month).
4. **Send.** A different finance/admin person → **Send**: one transfer per educator for all their approved payouts,
   reference `IQS-PO-<yymmddHHii>-<random>-<educator>`. Educators without bank details, without a verified identity
   check, whose account name doesn't match, or under ₦1,000 (`payout_min_minor`), wait for the next run.
5. **Confirm.** `transfer.success` → paid (ledger `payable:tutors` → `cash:paystack`, the educator is notified);
   `transfer.failed` / `transfer.reversed` → failed, approved again next run. The reference makes retries safe.

### 8.4 Costs (check current pricing)

At the time of writing Paystack charged about ₦10 per transfer up to ₦5,000, ₦25 up to ₦50,000 and ₦50 above, plus a
₦50 stamp duty on transfers of ₦10,000 or more from the balance (from February 2026). One transfer per educator per run
keeps this small; IQSkool absorbs it (not deducted from educators) — change in `payouts_send()` if the business decides
otherwise.

### 8a. Tutor identity check (KYC), built

Payouts go only to an educator whose identity IQSkool has checked (`includes/kyc_functions.php`, `kyc_payable()`):

| Step | Where | What happens |
|---|---|---|
| 1. Submit | Tutor → **Payouts** or Teach → **eTutor** → *Identity check* | Legal name, date of birth (18+), ID type and number (NIN or BVN 11 digits, passport, driver's licence, voter's card), optional address, and a JPEG, PNG or PDF of the ID up to 5 MB. Confirmed email required; 5 tries an hour. |
| 2. Store | `en_payout_kyc`, `storage/private/kyc` | The ID number is encrypted (last 4 shown). The document is encrypted with `APP_KEY` and kept outside the web root. Status `pending`. |
| 3. Review | Finance → **Identity checks** (`/finance/kyc`) | Finance compares the document with the name and date of birth, and sees whether the bank's account name matches. Each download is audited. Nobody can review their own check. Reject needs a reason. |
| 4. Result | Notification | `verified`, or `rejected` with the reason. The educator can fix it and submit again; resubmitting returns it to `pending`. |
| 5. Pay | Finance → **Payouts** → Send | Skips anyone not verified or whose account name doesn't share at least two names with the legal name. The money stays owed and goes in a later run. The page lists who is waiting and why. |

- **Turning it off.** `KYC_REQUIRED=0` (`payments.kyc.required`) turns the check off; only the bank account is then
  needed. Keep it on in production.
- **Later, automatic checks.** A licensed Nigerian identity service, for example one that checks a NIN with NIMC or a BVN
  through NIBSS (Paystack's BVN match, Dojah, Prembly, Smile ID or VerifyMe), can confirm the number and name before a
  person looks. It plugs into `kyc_submit()`: store the provider's reference and pre-fill the review. These are
  database lookups, not AI. Choose the provider under D-18.
- **Retention.** Keep documents while the educator is paid through IQSkool and as long as the payment records require,
  then delete them with the account (data-retention policy).

## 9. Escrow: what Paystack does and does not do, and the options

**Paystack has no escrow product.** Collected money is IQSkool's balance; nothing stops IQSkool paying it out early, and
once money is transferred to a tutor (or settled to a tutor's subaccount) Paystack cannot pull it back for a refund.
IQSkool therefore keeps the escrow **itself**: a ledger (`bil_escrow_holds`, `bil_escrow_entries`, account
`escrow:held`) that releases money only for classes delivered, plus the rules below.

### 9.1 IQSkool's escrow rules (built)

| Rule | Detail |
|---|---|
| What is held | Live tutoring bookings (per session: sessions/week × 13 weeks per quarter), eTutor places (per lesson: lessons/month × months), mentoring (per minute: hours/month × months × 60) |
| Release | A completed session (with notes) → waits `ESCROW_DISPUTE_HOURS` (48 h) → payout. eTutor: the month's delivered lessons at the monthly run |
| Dispute | The family can **Raise a problem** while a class is waiting; finance releases or refunds it |
| Not delivered | Holds close 7 days after the term ends; what was never delivered becomes a refund request (the family is the requester) |
| Cancelled | `escrow_cancel()` refunds everything not yet delivered |
| Freeze | Finance can freeze a hold (chargeback, safeguarding concern): nothing is released |
| Exact sums | Cumulative rounding: releases + fees + refunds always add up to what was paid, to the kobo |
| Fee | The platform fee is earned per delivered class (tier-based: tutoring 15–25 %, eTutor 15 %, mentoring 15–20 %) |

### 9.2 Where the held money physically sits — options

| Option | How it works | Good | Watch out | Fit |
|---|---|---|---|---|
| **A. Paystack balance + Transfers** (built, default) | Keep collections in the Paystack balance; pay educators by Transfer as classes are delivered | One provider; refunds to card come from the same balance; nothing to build | The balance is not a segregated account; needs the settlement/balance set-up **(confirm)**; transfer fees | **Launch and early growth** |
| **B. Paystack + Kuda Business** (adapter built: `PAYOUT_PROVIDER=kuda`) | Sweep held funds daily to a dedicated Kuda Business account named for client/escrow funds; pay educators via the Kuda API; keep a refund float in Paystack | A real, separate bank account with statements; low transfer fees (Kuda's published tiers were about ₦9–₦15 per transfer to other banks, Kuda-to-Kuda free — **confirm current pricing**); sub-accounts can ring-fence escrow | Two providers to reconcile; Kuda Business API onboarding (full business account, API activation, keys); card refunds still need Paystack | **Recommended once held money is material (e.g. > ₦5m) or finance wants bank-statement reconciliation** |
| **C. Paystack subaccounts with manual/delayed settlement** | Each tutor is a subaccount; their split is held until settlement | Paystack moves the money | Must be enabled by Paystack **(confirm)**; once settled it cannot be refunded through Paystack; per-tutor KYC; hard to release per class | Not recommended for per-class escrow |
| **D. Flutterwave transfers / subaccounts** | Same pattern as A on Flutterwave (IQSkool already has a Flutterwave collections adapter) | A second rail if Paystack is down | Same "not escrow" limits as A | Backup rail |
| **E. Licensed escrow or trustee** | A bank/trustee holds client funds under a trust deed; IQSkool instructs releases | Strongest protection and regulatory comfort | Cost, contracts, slower | When regulators, partners or investors require it |

**Recommendation:** run **A** at launch (it is built and tested end to end in mock mode), keep the money logic in
IQSkool's ledger as now, and move payouts to **B (Kuda Business)** when held balances grow or finance wants a separate
bank account for client money — only `PAYOUT_PROVIDER` changes. Take legal advice before launch on holding money on
behalf of tutors (terms should say IQSkool collects as the tutor's commercial agent and holds the money until delivery,
with the refund rules above); move to **E** if that advice or a regulator requires it.

### 9.3 Setting up Kuda Business payouts (option B)

1. Open a **Kuda Business** account for the company (separate from operations if possible; name it for client funds).
2. In the Kuda Business dashboard **activate the Business API** and generate keys (the FAQ mentions a client ID and keys);
   whitelist the server IP if asked.
3. Set `PAYOUT_PROVIDER=kuda`, `KUDA_EMAIL`, `KUDA_API_KEY`, `KUDA_ACCOUNT_NUMBER` (and `KUDA_BASE_URL` for Kuda's
   sandbox first). Check the request/response field names in `includes/payments/kuda_functions.php` against Kuda's
   current docs (docs.kuda.com) — the adapter follows Kuda's service-type envelope (`NAME_ENQUIRY`,
   `SINGLE_FUND_TRANSFER`, `TRANSACTION_STATUS_QUERY`) and is exercised in mock mode only.
4. Move held money: a daily Paystack → Kuda transfer of the escrow balance (finance task, or automate later), leaving a
   refund float in Paystack.
5. Educators re-save their bank account once (the account number is needed at send time; it is stored encrypted).
6. Payouts: approve → send as before; `scripts/escrow-run.php` checks pending Kuda transfers (TSQ) nightly.
7. Ledger: Kuda payouts book `payable:tutors` → `cash:kuda`; record the sweep as `cash:paystack` → `cash:kuda`.

### 9.4 Manual bank file (any bank)

`PAYOUT_PROVIDER=manual`: **Send** marks the run "sending" and **Download bank file** gives a CSV (reference, bank code,
bank, account number, name, amount, narration) for your bank's bulk-payment upload. After the bank confirms, **Mark paid**
for each reference. Treat the CSV as sensitive (it contains account numbers): download, upload, delete.

## 10. Subaccounts and split payments (other uses)

`POST /subaccount {business_name, settlement_bank, account_number, percentage_charge}` and transaction splits
(`split_code` or `subaccount` on initialise, `bearer` for who pays fees) move money at payment time. IQSkool does **not**
use them for tutoring (money must wait for delivery). Possible later uses: partner schools or affiliates who are paid
instantly with no delivery risk.

## 11. Plans and subscriptions

IQSkool sells **prepaid terms** (3, 6 or 12 months; tutoring 3 or 6; eTutoring 1, 3 or 6; mentoring 1 or 3) — not
auto-renewing card subscriptions — so families are never charged without acting (renewal reminders at 14 and 3 days).
Paystack Plans/Subscriptions (`POST /plan`, `POST /subscription`, events `subscription.create`, `invoice.payment_failed`)
can be added later for opt-in auto-renewal; the fulfilment code would stay the same (one invoice per renewal).

## 12. Testing

| Level | How |
|---|---|
| Laptop, no keys | Mock checkout `/dev/paystack`; mock banks, name enquiry and transfers; `php scripts/auth-smoke.php` journeys 13, 14, 33, 39 |
| Staging, test keys | `sk_test_…`: Paystack's test checkout. Card **4084 0840 8408 4081**, any future expiry, CVV **408**, PIN **0000**, OTP **123456**. Test transfers use Paystack's test banks/accounts |
| Webhooks on staging | Point the test webhook URL at staging; a tunnel (e.g. cloudflared) for a laptop. Check the stored events in `bil_provider_events` |
| Escrow timing | `escrow_run('<future UTC time>')` in a PHP shell releases as if that time had come |

Never use live keys or real cards for testing.

## 13. Go-live checklist

- [ ] Business verified on Paystack; live keys in the production `.env` only (not in Git, not in logs).
- [ ] Live webhook URL set; signature check passing (test with a ₦100 live payment, then refund it).
- [ ] Web server IP allow-list for `/webhooks/paystack` **(confirm IPs)**; HTTPS only.
- [ ] Settlement/balance set-up agreed with Paystack so held money is available for transfers and refunds **(confirm)**.
- [ ] Transfers enabled; OTP decision made (§8.2); a ₦100 test transfer to a staff account succeeded and the webhook marked it paid.
- [ ] Two named finance people (approver ≠ sender); staff 2FA on.
- [ ] Cron: `reconcile-payments.php` daily, `escrow-run.php` nightly, `etutor-payouts.php` on the 1st, `renewal-reminders` daily.
- [ ] `ESCROW_DISPUTE_HOURS` and the refund/escrow wording in the terms reviewed by a lawyer.
- [ ] Finance runbook: weekly settlement check, monthly payout run, disputes (§7).
- [ ] Optional: Kuda Business account and API keys ready for `PAYOUT_PROVIDER=kuda` (§9.3).
- [ ] Demo data and one-click demo sign-in are off (`APP_ENV=production`).

## 14. Sources

- Paystack API reference: [Transfers](https://paystack.com/docs/api/transfer/), [Transfer recipients](https://paystack.com/docs/api/transfer-recipient/), [Transfers control (OTP)](https://paystack.com/docs/api/transfer-control/), [Bulk transfers](https://paystack.com/docs/transfers/bulk-transfers/), [Split payments](https://paystack.com/docs/payments/split-payments)
- Paystack pricing: [paystack.com/pricing](https://paystack.com/pricing), [Transfers pricing](https://support.paystack.com/en/articles/2130370), [Stamp duty on NGN transfers](https://support.paystack.com/en/articles/7573314)
- Kuda Business API: [Developer docs](https://docs.kuda.com/), [Getting started](https://business-support.kuda.com/en/articles/9757994-getting-started-with-the-kuda-business-api), [Pricing](https://business-support.kuda.com/en/articles/11090215-kuda-business-api-pricing)
