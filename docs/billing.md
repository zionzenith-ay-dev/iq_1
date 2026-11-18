# IQSkool — Billing

> Owner: Finance lead + Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: plans, subscriptions, invoices, tax, refunds, ledger and reconciliation. Related: [ARCHITECTURE.md §9.4](./ARCHITECTURE.md) · [DATABASE.md §5.4](./DATABASE.md) · [OPERATIONS.md P10](./OPERATIONS.md) · `includes/billing_functions.php`

## 1. Price book (NGN)

| Code | Plan | Unit | Price | Rules |
|---|---|---|---|---|
| `plan.free` | Free | learner | ₦0 | Limits in entitlements |
| `plan.pro` | Pro | learner / month | ₦4,500 | TechKids Pro courses included |
| `plan.elite` | Elite | learner / month | ₦6,500 | + Elite courses |
| `plan.genius` | Genius | learner / month | ₦9,000 | + Genius courses; 12-month price lock |
| `bulk.family` | Family | household / month | ₦7,500 | Exactly up to **2 children**, Pro-level access |
| `bulk.family_plus` | Family Plus | household / month | ₦12,500 | **3–5 children**, Pro-level access + live clubs, tutor review credits |
| `bulk.teacher_pro` | Teacher Pro | educator / month | ₦5,000 | EdNet Pro limits |
| `seat.school` | School | learner / year | ₦3,500 | All learner modules + EdNet for the school's teachers; invoiced, billable per term |

Tenures: monthly, 6 months (−10%, `discount_bps` 1000), 12 months (−20%, 2000), and per-term for schools. Non-NGN prices: pending decision D-02.

## 2. Subscriptions

States: `trialing → active → past_due → grace → canceled/expired`. Upgrades take effect immediately with proration credit; downgrades at period end. Family plans enforce child counts when adding children. Cancel in ≤ 3 taps; access continues to period end.

## 3. Dunning

Reminder 3 days before renewal → charge → on failure retry day 1, 3, 7 (SMS/WhatsApp/email with bank transfer and USSD options) → 7-day grace → Free plan. Progress is never deleted.

## 4. Invoices, receipts and tax

Sequential invoice numbers per entity; VAT 7.5% in Nigeria (UK VAT etc. per market); receipts emailed; school invoices with PO numbers and bank details; credit notes for refunds.

## 5. Refunds

Self-serve within 7 days of the first payment; otherwise support request with reason; refunds above the support limit need finance approval; reversing ledger entries; provider refund confirmed by webhook.

## 6. Webhooks

Signature check → store raw (`bil_provider_events`, unique) → 200 → idempotent processing → **server-to-server verification** before granting access.

## 7. Ledger

Double-entry rows in `bil_ledger_entries` for every movement (payment, refund, fee, revenue recognition). Each `txn_id` sums to zero; a nightly check fails loudly otherwise.

## 8. Reconciliation

Daily 02:00 WAT: provider settlements vs `bil_payments` vs ledger; differences open finance tickets; target zero unexplained differences.

## 9. Metrics for Finance

MRR movements (new, expansion, contraction, churn, reactivation), ARPA by plan, involuntary churn, payment success by method — definitions in the business guide Part 6.

## 9b. Resource Hub revenue

- **Own items:** included in a plan tier (`rs_items.included_in_tier`) or sold one-off as `cat_products` kind `resource`; one-off purchases use the normal checkout, create ledger entries and grant `rs_library_items`.
- **Affiliate commissions:** non-recurring revenue recorded from `rs_affiliate_conversions` when approved; reconciled monthly against partner statements; reversals create reversing ledger entries. Reported separately from MRR.
- Decisions: which items each plan includes and one-off prices (D-14); partner terms (D-15).

## 10. Tests required

Paid, failed, duplicate webhook, refund, renewal, Resource Hub one-off purchase and affiliate conversion reversal, dunning to grace to Free, upgrade with proration, Family child limit, school seats reassignment, VAT on invoice.
