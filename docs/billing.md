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

**Terms (step 0.9, 18 Nov 2026):** everything is bought for a fixed term of **3, 6 or 12 months**, paid upfront, with **no automatic renewal** — the parent (or adult) chooses to extend. 3 months = 3 × the monthly price; 6 months −10% (`discount_bps` 1000); 12 months −20% (2000). Monthly prices stay as the list price on the pricing page but are not sold at checkout. Schools are invoiced per learner per year (step 2.5). Non-NGN prices: pending decision D-02.

### 1a. What each plan unlocks (`cat_products.features.modules`)

| Plan | StudyMate | ExamPrep | MindGames | Olympiad | Also |
|---|---|---|---|---|---|
| Free | Taster: the first topic of every subject (lesson and practice) — decided 19 Nov 2026 | Limited (overview, 2 mocks/month later) | Limited (chess, Q-Maths) | Daily challenge | — |
| Pro | Full (roadmap, review, labs, AI helper) | Full (mocks, CBT, reports) | Full (leagues, tournaments, Q-Code, word tiles, Q-Lang) | Monthly contests | TechKids Pro courses |
| Elite | Full | Full | Full | + qualifiers | **Tutor StudyMate subjects** |
| Genius | Full | Full | Full | All, incl. finals | Tutor subjects; **10% off live tutoring**; price lock |
| Family / Family Plus | Pro level for each covered child | Pro | Pro | Monthly | Family Plus: tutor subjects |

**StudyMate and TechKids inside a page:** on Free, the first topic of every StudyMate subject and Module 1 of every TechKids course are open as tasters; Pro, Elite and Genius open every StudyMate topic, and a TechKids course is fully open when the plan reaches the course's tier (`tk_courses.tier`). The lesson, practice and quiz handlers check the same rule (`sm_can_open()`, `techkids_can_open()`), so a locked topic can't be submitted directly. `/learn/techkids` and `/learn/techkids/course` therefore no longer declare `requires`.

Learner pages declare `requires` in `config/dashboards.json`; `dashboard_page()` shows an upgrade panel instead of the page when the learner's plan is lower (children are told to ask a parent). The learner's plan and end date show in the top bar.

### 1b. One-off items (all time-limited)

| Item | Price | Access | Who pays |
|---|---|---|---|
| EdNet course (booked one at a time) | 3 months ₦5,000 for educator, school-leader and management courses; ₦3,000 for parent, children's-home and special-needs courses; 6 and 12 months by the term rule (₦9,000 / ₦16,000 and ₦5,400 / ₦9,600) — **provisional, decision D-16** | Lessons, checks and certificate until the end date; progress is kept if they book again | The educator or parent |
| Resource Hub own item (eBook, eWorkbook, software) | `rs_items.price_minor` is the 3-month price; 6 and 12 months by the term rule | `rs_library_items.expires_at` for the chosen child (or the adult) | A guardian, or a learner aged 18 |
| Live tutoring | Tutor's monthly rate × 3 or 6 months (Genius: −10%) | Booking `starts_on`–`ends_on` | A guardian |

### 1c. Checkout flow

1. `/checkout?type=plan|course|resource|tutoring&…&months=3|6|12` → `billing_quote()` builds the lines (family bundles add one ₦0 line per covered child).
2. **Pay** → `checkout_create()`: open invoice, lines with `item_type`/`item_ref`/`learner_id`/`term_months`, pending payment, unique reference → Paystack `transaction/initialize` → hosted checkout (card, bank, USSD, transfer).
3. Paystack returns to `/checkout/return?reference=…` **and** posts the signed webhook `/webhooks/paystack`. Both call `billing_confirm()`, which **verifies with `transaction/verify`**, checks amount and currency, then — once, under a row lock — marks the invoice paid, grants entitlements, writes the ledger and emails the receipt.
4. Renewals extend from the current end date of the same plan or course.
5. Local machines without a key use the mock gateway `/dev/paystack` (`PAYSTACK_MOCK=1`, `APP_ENV=local`).

Go-live: set `PAYSTACK_SECRET` (`sk_test_…` first, then `sk_live_…`), register the webhook URL `<APP_URL>/webhooks/paystack` in the Paystack dashboard, and run a ₦100 live test.

## 2. Terms instead of subscriptions ([ADR-020](./decisions/ADR-020-prepaid-terms.md))

Nothing renews automatically. Every plan, course, Resource Hub item and tutoring booking is **prepaid for a term** (3, 6 or 12 months; tutoring 3 or 6) and recorded as an entitlement with a start and end date in `bil_entitlements`. Buying the same item again **extends** the end date. A higher plan bought mid-term starts at once and runs alongside the old one (the best active plan applies; no proration). Family plans enforce child counts when children are covered. At the end date access returns to Free; progress is never deleted.

## 3. Renewal reminders (replaces dunning)

Because nothing is charged automatically, there are no failed renewals to retry. `scripts/renewals.php` (hourly, step 0.9 — still to build) sends a reminder 14 and 3 days before each end date by email, and by WhatsApp or SMS where the guardian opted in, with a link to buy the next term by card, transfer or USSD. Schools get an invoice for the next term 30 days before the end date.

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

## 9c. Tutor marketplace (step 4.x, brought forward)

- **Who:** tutors in the **top 3% (Platinum), 10% (Gold) or 20% (Silver)** of educators ranked by their latest signed-off, non-self appraisal (appraiser's average rating), who have completed **Safeguarding Essentials, Assessment for Learning, and Lesson Planning that Works**. Tutors are appraised by a school or by the IQSkool tutor network (an organisation of type `tutor_org`). Tiers are recalculated whenever a tutor opens their dashboard; a tutor who drops out of the top 20% is paused.
- **Live tutoring:** parents search by child, exam (any ExamPrep exam) and subject; matches are ranked by subject match, tier, appraisal score and spare capacity. Bookings are **3 or 6 months**, paid upfront. Platform fee 15% / 20% / 25% (Platinum / Gold / Silver); the rest is scheduled as equal monthly payouts (`en_payouts`, source `booking`). Capacity: 30 / 20 / 10 learners.
- **Tutor StudyMate subjects:** eligible tutors create subjects (level, optional exam, units), submit for review; authors publish or request changes. Published subjects appear for learners on plans with `tutor_subjects` (Elite, Genius, Family Plus).
- **Royalties:** monthly (`scripts/royalties-run.php`, or Finance → Payouts): for each learner with a plan, the share of their StudyMate minutes spent in a tutor's subject × that learner's monthly plan revenue × the tutor's share (50% / 40% / 30%). Lines in `en_royalty_lines`; payouts in `en_payouts` (source `royalty`).
- **Ledger:** tutoring payments split into `revenue:sales` (fee) and `payable:tutors`.
- **Decisions needed:** D-16 course prices; D-17 tutoring fee and royalty percentages; D-18 payout method (Paystack Transfers recommended) and tutor KYC.

## 10. Tests required

Built and passing (`scripts/auth-smoke.php`, `tests/Feature/BillingRulesTest.php`): paid, failed, repeated confirmation (no double grant), invalid webhook signature, ledger balances, renewal extends the end date, course booking with access end date, Resource Hub one-off purchase, plan gates by tier, tutoring booking → payouts, royalties. Still to write: refund, renewal, Resource Hub one-off purchase and affiliate conversion reversal, dunning to grace to Free, upgrade with proration, Family child limit, school seats reassignment, VAT on invoice.
