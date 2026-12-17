# IQSkool — Billing

> Owner: Finance lead + Tech lead · Last reviewed: 2026-12-14 · Status: Current
> Purpose: plans, subscriptions, invoices, tax, refunds, ledger, reconciliation, tutoring escrow, mentoring and educator payouts. Paystack set-up end to end (payments, webhooks, refunds, transfers, escrow options incl. Kuda): [paystack-integration.md](./paystack-integration.md). Related: [ARCHITECTURE.md §9.4](./ARCHITECTURE.md) · [DATABASE.md §5.4](./DATABASE.md) · [OPERATIONS.md P10](./OPERATIONS.md) · `includes/billing_functions.php`

## 1. Price book (NGN)

| Code | Plan | Unit | Price | Rules |
|---|---|---|---|---|
| `plan.free` | Free | learner | ₦0 | Limits in entitlements |
| `plan.pro` | Pro | learner / month | ₦4,500 | StudyMate + MindGames (all subjects, ExamPrep, games, leagues) |
| `plan.elite` | Elite | learner / month | ₦6,500 | + Olympiad qualifiers, tutor subjects |
| `plan.genius` | Genius | learner / month | ₦9,000 | + Olympiad finals, 10% off live tutoring; 12-month price lock |
| `plan.super` | Super | learner / year | ₦349,250 ($250) | Everything in Genius + **every StudyMate class category** (`studymate.all_levels`); **12 months only** (`billing_plan_terms()`), PL-083 |
| `bulk.family` | Family | household / month | ₦7,500 | Exactly up to **2 children**, Pro-level access |
| `bulk.family_plus` | Family Plus | household / month | ₦12,500 | **3–5 children**, Pro-level access + live clubs, tutor review credits |
| `bulk.teacher_pro` | Teacher Pro | educator / month | ₦5,000 | EdNet Pro limits |
| `seat.school` | School | learner / year | ₦3,500 | All learner modules + EdNet for the school's teachers; invoiced, billable per term |

**Terms (step 0.9, 18 Nov 2026):** everything is bought for a fixed term of **3, 6 or 12 months**, paid upfront, with **no automatic renewal** — the parent (or adult) chooses to extend. 3 months = 3 × the monthly price; 6 months −10% (`discount_bps` 1000); 12 months −20% (2000). Monthly prices stay as the list price on the pricing page but are not sold at checkout. Schools are invoiced per learner per year (step 2.5). Non-NGN prices: pending decision D-02.

### 1a. What each plan unlocks (`cat_products.features.modules`)

| Plan | StudyMate | ExamPrep | MindGames | Olympiad | Also |
|---|---|---|---|---|---|
| Free | Taster: the first topic of every subject (lesson and practice) — decided 19 Nov 2026 | Limited (overview, 2 mocks/month later) | Limited (chess, Q-Maths) | Daily challenge | — |
| Pro | Full (roadmap, review, labs, AI helper) | Full (mocks, CBT, reports) | Full (leagues, tournaments, Q-Code, word tiles, Q-Lang) | Monthly contests | — |
| Elite | Full | Full | Full | + qualifiers | **Tutor StudyMate subjects** |
| Genius | Full | Full | Full | All, incl. finals | Tutor subjects; **10% off live tutoring**; price lock |
| Family / Family Plus | Pro level for each covered child | Pro | Pro | Monthly | Family Plus: tutor subjects |

**Subscription vs add-ons (PL-064, 14 Dec 2026; confirmed by the client 15 Dec 2026, decision D-23):** a plan is the subscription for **StudyMate and MindGames**. TechKids courses, Resource Hub items and EdTech (EdNet courses, tutoring) are **premium add-ons**, paid for separately. A TechKids course can be bought on top of a plan or on its own, with no plan. Plans no longer open TechKids courses by tier.

**StudyMate and TechKids inside a page:** on Free, the first topic of every StudyMate subject is open as a taster; Pro, Elite and Genius open every StudyMate topic. Module 1 of every TechKids course is free for everyone; the other modules open only when the course has been bought for that learner (`bil_entitlements.feature = 'techkids:<slug>'`, no end date — see §1b). The lesson, practice and quiz handlers check the same rule (`sm_can_open()`, `techkids_can_open()` → `techkids_owned()`), so a locked topic can't be submitted directly. `/learn/techkids` and `/learn/techkids/course` therefore no longer declare `requires`.

Learner pages declare `requires` in `config/dashboards.json`; `dashboard_page()` shows an upgrade panel instead of the page when the learner's plan is lower (children are told to ask a parent). The learner's plan and end date show in the top bar.

### 1b. One-off items and add-ons

| Item | Price | Access | Who pays |
|---|---|---|---|
| EdNet course (booked one at a time) | 3 months ₦5,000 for educator, school-leader and management courses; ₦3,000 for parent, children's-home and special-needs courses; 6 and 12 months by the term rule (₦9,000 / ₦16,000 and ₦5,400 / ₦9,600) — **provisional, decision D-16** | Lessons, checks and certificate until the end date; progress is kept if they book again | The educator or parent |
| Resource Hub own item (eBook, eWorkbook, Ed-tool, software) | `rs_items.price_minor` is the **one-off** price (PL-074: no 3/6/12-month terms) | `rs_library_items` for the chosen child (or the adult), `expires_at` NULL: theirs to keep | A guardian, or a learner aged 18 |
| Live tutoring | Tutor's monthly rate × 3 or 6 months (Genius: −10%) | Booking `starts_on`–`ends_on` | A guardian |
| TechKids course (add-on) | One-off fee per course, `cat_prices` of product `techkids.<slug>` (`course_addon`, `one_time`). Set by the client on 16 Dec 2026 (PL-072), by level: **Pro-1** Computer Literacy ₦25,000; Scratch, Business Development, Python ₦50,000 · **Pro-2** Web Design, App Design, Digital Marketing, Mobile App Development ₦50,000 · **Elite-1** Data Analysis, Graphics Design, Media Production, Project Management ₦60,000 · **Elite-2** Computer Networking, Java ₦70,000; IoT and Robotics, Business Intelligence, Game Development ₦80,000 · **Genius** AI Engineering, Cloud Computing ₦80,000; Cybersecurity, Data Science, System Administration, Web3 ₦100,000. Level = `tk_courses.tier` + `tk_courses.level` (migration 251); fees in `scripts/dev/generators/gen_tk_course_fees.py` | Every module, **kept for good** (entitlement with no end date) | A guardian, or a learner aged 18 |

**Cart (PL-064):** on `/pricing` each course in the fee table has a **Select** button (POST `/handlers/cart`, CSRF, rate-limited, same-site return only). The cart lives in the session (`includes/cart_functions.php`, up to 12 courses) and can also hold one single-learner plan (Pro, Elite or Genius). `/cart` shows the courses, an optional plan and the total; **Continue to checkout** opens `/checkout?type=cart`, where the payer picks one learner and the term (only when the cart has a plan). `billing_quote()` builds the lines from the price book (`cart_quote_lines()`): a `plan` line plus one `techkids` line per course (`term_months` NULL); a course the learner already owns is refused. Fulfilment (`billing_fulfil_line`, item type `techkids`) grants `techkids:<slug>` with source `purchase`; the cart is emptied on the paid return page.

**Choose a plan → cart → sign in → pay (PL-067):** "Choose this plan" on every buyable plan card (Pro, Elite, Genius, Family, Family Plus) is a POST to `/handlers/cart` (`action=plan`) that puts the plan in the cart and opens `/cart`; the button then reads "In your cart". School plans stay quote-only. From `/cart`, **Continue to checkout** needs an account: a signed-out visitor is sent to `/login` (or can sign up) and comes back to `/checkout?type=cart` afterwards (`$_SESSION['after_login']`, honoured by both login and register). Family plans in the cart cover 2–5 chosen children (checkboxes, one header line plus a ₦0 line per child, as for `bulk` checkout); courses need one learner. A payer with no children yet sees "Add a child" and "Continue free instead"; `/cart` also offers **Continue free** (`/start`) for visitors not ready to pay.

**Add to cart from each offer's page (PL-070):** the cart also holds up to 12 **items** (`CART_ITEM_KINDS`): `ednet` (an EdNet course, slug, 3/6/12 months, `course.<slug>` price), `resource` (a paid Resource Hub item, bought once: months 0, one-off price; PL-074) and `specialist` (an open mentoring programme by an eligible educator: hours a month from `payments.mentoring_hours`, 1 or 3 months from `payments.mentoring_months`, priced hourly rate × hours × months). One shared buy box (`templates/partials/buy-box.php`) posts `action=add_item` (kind, ref, months, hours) to `/handlers/cart` from `/techkids/course`, `/resource-hub/item`, `/courses/course` (signed in, without access), each specialist card on `/ednet#specialists` and the /pricing pop-ups; the form never carries a price. Prices are re-read from the price book or the offer on every view and at checkout (`cart_item_info()`), so a changed or closed offer drops out. A child's session cannot shop (`cart_can_shop()`; the handler and `billing_quote` refuse it). At checkout an EdNet course is the payer's (`course` line, no learner), a resource is for the payer or the one chosen child, and a specialist programme needs exactly one child: `mentoring_subscribe()` records a `pending_payment` subscription and `mentoring_quote_line()` adds its line, so fulfilment is the same as a direct mentoring booking. The paid return page empties the cart when the invoice came from the cart (`$_SESSION['cart_checkout_ref']`).

**Display currencies (PL-064):** a **Show prices in** menu on `/pricing` and `/cart` (₦, US$, €, GH₵, R, KSh; C$ and E£ from PL-074) shows approximate amounts with `Intl.NumberFormat` (`public/assets/js/currency.js`). Rates are set by hand in `config/currency.php` (env `CURRENCY_RATE_<CODE>`, `CURRENCY_RATES_DATE`) and are shown with their date. **Payment is always in naira** through Paystack; this does not settle decision D-02 (non-NGN prices).

**Currency everywhere (PL-066):** the currency choice now applies across the whole site, not only `/pricing` and `/cart`. Every customer-facing price is printed with `money_html()` (`<span data-money="kobo">`), `t_money()` (a sentence with amounts) or `money_text()` (fixed copy such as FAQ answers and help articles that states "₦4,500"); the rates sit on `<body data-currency-rates>` and `currency.js` converts every such span on every page, public and dashboard. A second, compact menu sits in the footer of every public page; both menus share the saved choice (`localStorage iqs-currency`). Checkout lines and totals show the naira amount followed by "(≈ US$…)" (`data-money-keep`), because payment is in naira. Records stay in naira only: receipts, invoices, escrow, payouts, school invoices, admin and finance pages, the Paystack pay button and `<option>` text.

**Rates review before launch (PL-066):** rates were reviewed on 15 Dec 2026 against the CBN official (NFEM) close of 14 Dec 2026 (₦1,397.53 per US$; the parallel market was about ₦1,525) and published cross rates: US$ ₦1,397, € ₦1,510, GH₵ ₦120, R ₦82, KSh ₦10.75 (CBK KSh 130.1 per US$). The previous rates were 7–25% off. **Added 16 Dec 2026 (PL-074):** Canadian dollar C$ ₦951 (mid-market 3–8 Dec ₦950–953) and Egyptian pound E£ ₦25.5 (reference 5–12 Dec ₦25.2–25.6), with inactive price-book regions CA and EG. `php scripts/currency-check.php` prints the rates and their age and warns after 30 days (`--strict` exits 1, for a pre-launch checklist or cron); review again in the week before launch (late December 2026) and at least monthly after.

### 1c. Checkout flow

1. `/checkout?type=plan|course|resource|tutoring|cart&…&months=3|6|12` → `billing_quote()` builds the lines (family bundles add one ₦0 line per covered child).
2. **Pay** → `checkout_create()`: open invoice, lines with `item_type`/`item_ref`/`learner_id`/`term_months`, pending payment, unique reference → Paystack `transaction/initialize` → hosted checkout (card, bank, USSD, transfer).
3. Paystack returns to `/checkout/return?reference=…` **and** posts the signed webhook `/webhooks/paystack`. Both call `billing_confirm()`, which **verifies with `transaction/verify`**, checks amount and currency, then — once, under a row lock — marks the invoice paid, grants entitlements, writes the ledger and emails the receipt.
4. Renewals extend from the current end date of the same plan or course.
5. Local machines without a key use the mock gateway `/dev/paystack` (`PAYSTACK_MOCK=1`, `APP_ENV=local`).

Go-live: set `PAYSTACK_SECRET` (`sk_test_…` first, then `sk_live_…`), register the webhook URL `<APP_URL>/webhooks/paystack` in the Paystack dashboard, and run a ₦100 live test.

## 2. Terms instead of subscriptions ([ADR-020](./decisions/ADR-020-prepaid-terms.md))

Nothing renews automatically. Every plan, course and tutoring booking is **prepaid for a term** (3, 6 or 12 months; tutoring 3 or 6) and recorded as an entitlement with a start and end date in `bil_entitlements`. Resource Hub items and TechKids courses are one-off purchases with no end date. Buying the same item again **extends** the end date. A higher plan bought mid-term starts at once and runs alongside the old one (the best active plan applies; no proration). Family plans enforce child counts when children are covered. At the end date access returns to Free; progress is never deleted.

## 3. Renewal reminders (replaces dunning)

Because nothing is charged automatically, there are no failed renewals to retry. `scripts/renewals.php` (hourly, step 0.9 — still to build) sends a reminder 14 and 3 days before each end date by email, and by WhatsApp or SMS where the guardian opted in, with a link to buy the next term by card, transfer or USSD. Schools get an invoice for the next term 30 days before the end date.

## 4. Invoices, receipts and tax

Sequential invoice numbers per entity; VAT 7.5% in Nigeria (UK VAT etc. per market); receipts emailed; school invoices with PO numbers and bank details; credit notes for refunds.

**Built (step 0.9):** advertised prices include VAT, so each invoice records the VAT part of its total (`tax_minor` = total × 7.5 ÷ 107.5, rounded to the kobo; `subtotal_minor` = total − VAT) and receipts show "Includes VAT (7.5%)". *Assumption to confirm with the accountant:* consumer prices are VAT-inclusive ([D-21](./CLIENT_REQUIREMENTS.md)); if not, change `config/payments.php` `vat_bps` handling to add VAT on top. Sequential numbering per legal entity and credit notes follow with the entity set-up (L.1).

## 5. Refunds

Self-serve within 7 days of the first payment; otherwise support request with reason; refunds above the support limit need finance approval; reversing ledger entries; provider refund confirmed by webhook.

## 6. Webhooks

Signature check → store raw (`bil_provider_events`, unique) → 200 → idempotent processing → **server-to-server verification** before granting access.

## 7. Ledger

Double-entry rows in `bil_ledger_entries` for every movement (payment, refund, fee, revenue recognition, escrow hold and release, educator payout). Accounts: `cash:<provider>`, `revenue:sales`, `escrow:held`, `payable:tutors`, `payable:refunds`. Each `txn_id` sums to zero; a nightly check fails loudly otherwise.

## 8. Reconciliation

Daily 02:00 WAT: provider settlements vs `bil_payments` vs ledger; differences open finance tickets; target zero unexplained differences.

## 9. Metrics for Finance

Term revenue booked and recognised monthly over the term, **term renewal rate** (learners who buy the next term within 14 days of the end date), expansion (a higher plan bought mid-term), ARPA by plan, and payment success by method. There is no MRR or involuntary churn: nothing renews automatically (ADR-020). Definitions: [a0_saas_biz.md Part 6](./a0_saas_biz.md).

## 9b. Resource Hub revenue

- **Own items:** included in a plan tier (`rs_items.included_in_tier`) or sold one-off as `cat_products` kind `resource`; one-off purchases use the normal checkout, create ledger entries and grant `rs_library_items`.
- **Affiliate commissions:** non-recurring revenue recorded from `rs_affiliate_conversions` when approved; reconciled monthly against partner statements; reversals create reversing ledger entries. Reported separately from plan and course revenue.
- Decisions: which items each plan includes and one-off prices (D-14); partner terms (D-15).

## 9c. Tutor marketplace (step 4.x, brought forward)

- **Who:** tutors in the **top 3% (Platinum), 10% (Gold) or 20% (Silver)** of educators ranked by their latest signed-off, non-self appraisal (appraiser's average rating), who have completed **Safeguarding Essentials, Assessment for Learning, and Lesson Planning that Works**. Tutors are appraised by a school or by the IQSkool tutor network (an organisation of type `tutor_org`). Tiers are recalculated whenever a tutor opens their dashboard; a tutor who drops out of the top 20% is paused.
- **Live tutoring:** parents search by child, exam (any ExamPrep exam) and subject; matches are ranked by subject match, tier, appraisal score and spare capacity. Bookings are **3 or 6 months**, paid upfront. Platform fee 15% / 20% / 25% (Platinum / Gold / Silver). The payment is **held in escrow** (§9e) and released one completed session at a time (2 sessions a week × 13 weeks a quarter = 26 sessions for 3 months); sessions never delivered go back to the family. Bookings paid before escrow keep their equal monthly payouts (source `booking`). Capacity: 30 / 20 / 10 learners.
- **Tutor StudyMate subjects:** eligible tutors create subjects (level, optional exam, units), submit for review; authors publish or request changes. Published subjects appear for learners on plans with `tutor_subjects` (Elite, Genius, Family Plus).
- **Royalties:** monthly (`scripts/royalties-run.php`, or Finance → Payouts): for each learner with a plan, the share of their StudyMate minutes spent in a tutor's subject × that learner's monthly plan revenue × the tutor's share (50% / 40% / 30%). Lines in `en_royalty_lines`; payouts in `en_payouts` (source `royalty`).
- **Ledger:** tutoring payments are booked to `escrow:held`; each released session moves its value to `revenue:sales` (fee) and `payable:tutors`.
- **Decisions needed:** D-16 course prices; D-17 tutoring fee and royalty percentages; D-18 payout KYC provider for automatic NIN/BVN checks (manual KYC review and the payout method are built, §9g).

## 9d. eTutor (EdNet, step 2.4)

- **Referral share:** an account that signed up (or first joined) through an educator's eTutor link is that educator's referral (`en_etutor_referrals`, first link wins). Plans that account buys within `payments.etutor_referral_days` (365) earn the educator `payments.etutor_referral_bps` (10%) of the line. It is booked as a pending payout (source `referral`), and the ledger moves that share from `revenue:sales` to `payable:tutors`.
- **Direct eTutoring:** an educator's class has a monthly price, lessons a month and a class size. Families prepay 1, 3 or 6 months through checkout type `etutoring` (invoice line `item_type = etutoring`, `item_ref` = the waiting `en_etutor_subscriptions` row). On payment the whole amount is **held in escrow** (§9e), one unit per lesson promised (lessons a month × months).
- **Monthly payouts for lessons delivered:** `scripts/etutor-payouts.php` (cron on the 1st, or Finance → Payouts) releases, for each place covering the month, the lessons delivered (at most the lessons promised) from escrow as a payout (source `etutoring`), less the platform fee (`payments.etutor_fee_bps`, 15%).
  - **Shortfalls:** lessons not delivered that month are refunded from escrow (a refund request in the family's name for finance to approve). Places paid before escrow keep the old rule (share × delivered ÷ promised, the rest logged as `billing.refund_due`). The run is safe to repeat.
  - **End of term:** places past their end date are marked ended.
- **Limits:** prices from `payments.etutor_price_min_minor` (₦3,000) to `payments.etutor_price_max_minor` (₦200,000) a month; up to 20 lessons a month and 50 students a class.
- **Decision needed:** D-22, covering the fee, the referral share, and whether undelivered lessons are refunded or credited.
- **eTutoring add-on price list and tiered shares (step 4.1):** for new classes IQSkool sets the price by level band
  (₦10,000–₦20,000 a month for a cohort, ₦40,000 or ₦60,000 for a private class, +₦20,000 for special needs). The
  educator's share depends on their tier (Tier 1 = platinum, 2 = gold, 3 = silver) and whether the learner is their
  own (40/45/50%) or assigned by IQSkool (30/35/40%). An educator who only registered the learner earns 7/9/11% of
  the main plan and 10/12/14% of the add-on for the learner's first 2 paid months. There is a 50% bonus every 5th month
  for parent ratings of 70% or more. Prices and shares are edited at Admin → **eTutor pricing**. Full rules and worked
  examples: [etutor-payouts.md](etutor-payouts.md). Classes without a band keep the rules above.

## 9e. Tutoring escrow (step 4.x)

Families pay upfront; IQSkool **holds** the money and releases it to the educator **one delivered class at a time**.
Full guide, including where the money sits and the Kuda option: [paystack-integration.md §9](paystack-integration.md).

- **Holds** (`bil_escrow_holds`): one per paid live-tutoring booking (unit: session), eTutor place (unit: lesson) or mentoring subscription (unit: minute). `units_total` is what was promised; the hold closes `payments.escrow.close_grace_days` (7) after the term ends.
- **Releases** (`bil_escrow_entries`, kind `release`): completing a session (with notes) records a release that waits `ESCROW_DISPUTE_HOURS` (48) for the family; then the nightly `scripts/escrow-run.php` (or Finance → Escrow → **Release due classes**) turns it into a pending payout (source `escrow`). eTutor months are released at the monthly run with no extra wait.
- **Disputes:** while a release waits, the family can **Raise a problem** (Parent → **Payments held**). Finance → **Escrow** resolves it: release to the educator, or refund the family. Finance can **freeze** a hold (nothing is released).
- **Refunds:** when a hold closes, or a booking is cancelled, what was never delivered becomes a refund entry and a `bil_refunds` request in the family's name; a finance person approves it (§5). The ledger moves it from `escrow:held` to `payable:refunds` against the invoice, so the refund is paid from money already owed back.
- **Exact amounts:** the value of the first *n* units is ⌊total × n ÷ units⌋ and the fee is cumulative too, so releases + fees + refunds always equal what was paid.
- **Ledger:** payment → `escrow:held`; release → `payable:tutors` (educator share) + `revenue:sales` (fee); refund → `payable:refunds`.

## 9f. Mentoring for special students (step 4.x, FR-EN-18)

- **Who mentors:** only **platinum and gold** tutors (`payments.mentoring_tiers`, with the marketplace courses done) who apply at Tutor → **Mentoring** and are approved by an admin (Admin → **Mentors**). Approval needs the tutor to still be top tier; a suspended mentor's programmes are paused, and programmes of a tutor who drops out of the top tiers stop being listed.
- **Programmes:** audience (special educational needs, gifted and talented, talent development, skills, course or field choice, leadership, intensive exam coaching, career and university, study skills) and the **development areas** covered (at least one of strengths and talent, skills, career choices, course or field selection, study and learning, confidence and wellbeing, leadership), hourly rate **₦8,000–₦60,000** (`payments.mentoring_rate_min_minor` / `_max_minor`), session length 30–120 minutes, up to 10 places.
- **On the EdNet page (PL-074):** open programmes show in "Book a specialist or eTutor" (`/ednet#specialists`), three cards a row, ordered by `en_mentor_offers.sort_order` then tier and rate. Each card shows `summary` (one line, at most 140 characters, written by the mentor) or else the first sentence of the description (`mentoring_offer_summary()`). Mentors add and edit programmes at Tutor → **Mentoring**; an admin can edit the card summary, the order and the status (open, paused, closed) at Admin → **Mentors → Programmes on the EdNet page**. A programme's audience must be one of the five the table accepts (`MENTORING_OFFER_AUDIENCES`).
- **Special-kid onboarding first (PL-075):** a special-needs programme can only be booked for a child whose **special-kid onboarding** is done (`onboarding_done()`, checked in `mentoring_subscribe()`). The parent asks for it at Parent → eTutoring → **Specialists** with the child's needs and free times; an approved mentor with the special-needs specialism (the **Specialist** dashboard) books a 60-minute video session with parent and child, then records the evaluation, the confirmed needs, a weekly schedule map and the next step (subject-specific, general learning or both). The onboarding is **free** (not billed). Table `en_special_onboarding` (statuses requested → scheduled → completed, or cancelled).
- **Where families find it (PL-075):** the specialists section is the last section of `/parent/etutoring` (`#specialists`); `/parent/mentoring` redirects there.
- **Buying:** a parent chooses **hours per month** (2, 4, 6, 8 or 12) for **1 or 3 months**; price = hours × months × hourly rate, paid at checkout (`item_type = mentoring`). Platform fee 15% (platinum) or 20% (gold).
- **Delivery:** the mentor schedules sessions within the minutes bought (no overbooking), completes them with notes (shared with the family), and each completed session's minutes are released from escrow (§9e). Unused hours go back to the family when the subscription ends.
- **Growth plan:** each subscription has one plan (`en_dev_plans`, `en_dev_plan_items`). The mentor rates strengths (8 domains, 1–5) with evidence, records interests and aspirations, and adds steps — training, opportunity, activity, reading or milestone — with dates and status. The family sees it read-only at Parent → eTutoring → Specialists → **Growth plan**, the learner at **My growth plan**. It is not billed separately.

## 9g. Paying educators (step 4.x)

- **Bank details:** Tutor → **Payouts → Where we pay you**: bank + 10-digit NUBAN, checked by name enquiry; the Paystack transfer recipient is created; only the last 4 digits are shown and the number is stored encrypted.
- **Identity check (KYC):** educators complete it once (legal name, date of birth, ID and a photo of it); finance verifies it at Finance → **Identity checks**. Payouts go only to verified educators whose bank account name matches. See [paystack-integration.md §8a](paystack-integration.md).
- **Run:** Finance → **Payouts**: **Approve** pending payouts, then a **different** person **Sends** them — one transfer per educator through `PAYOUT_PROVIDER` (`paystack` Transfers, `kuda` Business API, or `manual` bank file). Under ₦1,000 or without bank details waits for the next run.
- **Confirmation:** Paystack `transfer.success` / `transfer.failed` / `transfer.reversed` webhooks (or Kuda status checks, or **Mark paid** for a bank file) settle the payouts; paid payouts move `payable:tutors` → `cash:<provider>` in the ledger.

## 10. Tests required

Built and passing (`scripts/auth-smoke.php`, `tests/Feature/BillingRulesTest.php`): paid, failed, repeated confirmation (no double grant), invalid webhook signature, ledger balances, renewal extends the end date, course booking with access end date, Resource Hub one-off purchase, plan gates by tier, tutoring booking → payouts, royalties. Still to write (with the work in the [Build map](#build-map)): refund and credit note, renewal reminder timing, affiliate conversion reversal, access returning to Free at the end date, a higher plan bought mid-term running alongside the old one, Family child limit, school seat reassignment, VAT on the invoice.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| BL-01 | The price book is the only source of prices; docs are checked against it. Public pages fall back to a built-in copy (`config/price_book.php`, checked against the seed) when the database cannot be read; checkout never does | ✅ | 0.9 | `database/seeds/reference/price_book.sql` · `config/price_book.php` · `tests/Unit/DocsConsistencyTest.php` · `tests/Unit/PriceBookFallbackTest.php` |
| BL-02 | 3, 6 and 12-month prepaid terms with 10% and 20% discounts | ✅ | 0.9 | `includes/billing_functions.php` · `tests/Feature/BillingRulesTest.php` |
| BL-03 | Checkout: quote, invoice, lines and Paystack hosted payment | ✅ | 0.9 | `public/checkout/index.php` · `public/handlers/checkout-create.php` · `includes/payments/paystack_functions.php` |
| BL-04 | Return page and signed webhook both confirm through `transaction/verify`, once | ✅ | 0.9 | `public/checkout/return.php` · `public/webhooks/paystack.php` · `includes/billing_functions.php` |
| BL-05 | Mock gateway for machines without a Paystack key | ✅ | 0.9 | `public/dev/paystack.php` |
| BL-06 | Entitlements with start and end dates; buying again extends; best active plan applies | ✅ | 0.9 | `includes/billing_functions.php` |
| BL-07 | Double-entry ledger per transaction | ✅ | 0.9 | `includes/billing_functions.php` · `tests/Feature/BillingRulesTest.php` |
| BL-08 | Receipt email | ✅ | 0.9 | `templates/emails/receipt.php` |
| BL-09 | Plan gates on learner pages and inside StudyMate and TechKids | ✅ | 0.9 | `includes/dashboard_functions.php` · `includes/studymate_functions.php` · `includes/techkids_functions.php` · `templates/partials/plan-gate.php` |
| BL-10 | EdNet course bookings with access end dates | ✅ | 2.4 | `includes/ednet_cpd_functions.php` · `public/handlers/cpd-enrol.php` |
| BL-11 | Live tutoring bookings (held in escrow, released per session) and royalties | ✅ | 4.1 | `includes/marketplace_functions.php` · `scripts/royalties-run.php` · `public/finance/payouts.php` |
| BL-12 | Billing pages for adults and parents | ✅ | 0.8 | `public/account/billing.php` · `public/parent/billing.php` |
| BL-13 | Renewal reminders 14 and 3 days before the end date — built: email, once each, grouped per buyer, can be switched off per plan; left: WhatsApp or SMS (with 1.4) | ◐ | 0.9 | `scripts/renewals.php` · `templates/emails/renewal-reminder.php` |
| BL-14 | Sequential invoice numbers and 7.5% VAT lines — built: VAT included in every price is recorded on the invoice and shown on receipts; left: sequential numbers per legal entity | ◐ | 0.9 | `includes/billing_functions.php` · `config/payments.php` |
| BL-15 | Invoice and receipt download — built: standalone receipt file (print or save as PDF); left: generated PDF | ◐ | 0.9 | `public/handlers/invoice-download.php` |
| BL-16 | Refunds — built: finance requests with a reason, a second person approves, Paystack refund, ledger entries, a full refund ends the access; left: self-serve within 7 days, credit notes | ◐ | 0.9 | `public/finance/refunds.php` · `public/handlers/admin-refund.php` · `includes/billing_functions.php` |
| BL-17 | Daily reconciliation and a ledger balance check (pending payments re-verified; unbalanced, unfulfilled, refund-due and failed-webhook problems reported) | ✅ | 0.9 | `scripts/reconcile-payments.php` · `includes/billing_functions.php` |
| BL-18 | School seats, per-learner yearly invoices and PO numbers | ✅ | 2.5 | `public/school/seats.php` · `public/handlers/seats-assign.php` · `public/school/billing.php` · `public/finance/invoices.php` |
| BL-19 | Flutterwave as the second gateway | ✅ | 2.5 | `includes/payments/flutterwave_functions.php` · `public/webhooks/flutterwave.php` |
| BL-20 | Resource Hub library grants and affiliate commissions | ✅ | 2.7 | `public/handlers/library-grant.php` · `public/webhooks/affiliate-postback.php` · `includes/affiliate_functions.php` |
| BL-21 | Tutor payouts through Paystack Transfers (or Kuda, or a bank file): verified bank accounts, identity check (KYC) reviewed by finance with the bank name matched to the legal name, approve and send by two people, transfer webhooks, ledger; left: automatic NIN/BVN lookup (D-18) | ✅ | 4.1 | `includes/escrow_functions.php` · `includes/kyc_functions.php` · `includes/payments/paystack_functions.php` · `includes/payments/kuda_functions.php` · `public/finance/payouts.php` · `public/finance/kyc.php` |
| BL-22 | Prices in other currencies and Stripe for the diaspora (D-02) — built: Stripe adapter and webhook; left: non-NGN price book | ◐ | 3.5 | `includes/payments/stripe_functions.php` · `public/webhooks/stripe.php` |
| BL-23 | eTutor: referral share on plans bought through an educator's link; direct eTutoring classes prepaid 1, 3 or 6 months; monthly payouts for lessons delivered, shortfalls refunded from escrow (D-22) | ✅ | 2.4 | `includes/etutor_functions.php` · `scripts/etutor-payouts.php` · `public/handlers/etutor-payouts-run.php` |
| BL-24 | Tutoring escrow: held per session, lesson or minute; released after a dispute window; disputes, freeze, refunds of undelivered classes; exact cumulative amounts | ✅ | 4.1 | `includes/escrow_functions.php` · `scripts/escrow-run.php` · `public/finance/escrow.php` · `public/parent/escrow.php` · `tests/Unit/EscrowFunctionsTest.php` |
| BL-25 | Mentoring subscriptions for special students: approved platinum and gold mentors, per-hour premium rate, hours per month, sessions within hours bought, paid from escrow | ✅ | 4.1 | `includes/mentoring_functions.php` · `public/tutor/mentoring.php` · `public/parent/mentoring.php` · `public/admin/mentors.php` · `tests/Unit/MentoringFunctionsTest.php` |
| BL-26 | eTutoring add-on price list by level band and class kind; tiered educator shares by origin (own, assigned, registered only for the first 2 months); 50% fifth-month bonus for parent ratings of 70%+; admin pricing page | ✅ | 4.1 | `includes/etutor_pay_functions.php` · `public/admin/etutor-pricing.php` · `public/parent/etutoring.php` · `docs/etutor-payouts.md` · `tests/Unit/EtutorPayFunctionsTest.php` |
