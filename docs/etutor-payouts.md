# IQSkool — eTutor Payouts: How Educators Are Paid

> Owner: Finance lead · Last reviewed: 2026-12-03 · Status: Current (built, step 4.x)
> Purpose: exactly how the eTutoring add-on is priced, how each month's money is split between the teaching educator,
> the educator who registered the learner, and IQSkool, the bonus, and what must be true before money is sent.
> Related: [billing.md §9c–9g](billing.md) · [paystack-integration.md §8](paystack-integration.md) · code:
> `includes/etutor_pay_functions.php`, `includes/etutor_functions.php` (`etutor_run_payouts()`), `includes/kyc_functions.php`

---

## 1. The eTutoring add-on

eTutoring is an **add-on**. A family can buy it on top of **any** main plan, including Free. The add-on and the plan
are independent: each is bought, renewed and refunded on its own, and either can run without the other.

**IQSkool sets the prices.** Educators no longer set their own. Admins change them at **Admin → eTutor pricing**
(`/admin/etutor-pricing`). The defaults are in `database/seeds/reference/etutor_pricing.sql`.

**A. Class cohort** (live online class of 5–20 learners), price per learner per month:

| Level band | Classes | Price / month |
|---|---|---|
| Junior elementary | Primary 1–2 | ₦10,000 |
| Middle elementary | Primary 3–4 | ₦12,000 |
| Senior elementary | Primary 5–6 | ₦12,000 |
| Junior high | JSS 1–3 | ₦15,000 |
| Senior high | SSS 1–3 | ₦15,000 |
| A-Level | A-Level | ₦20,000 |

**B. Private or special class**, one learner, per month:

| Class | Price / month |
|---|---|
| Private online class, elementary (Primary 1–6) | ₦40,000 |
| Private online class, high school (JSS, SSS, A-Level) | ₦60,000 |
| Special-needs private class | private price **+ ₦20,000** (₦60,000 elementary, ₦80,000 high school) |

Families prepay **1, 3 or 6 months**. The whole payment is **held in escrow** and released month by month for the
lessons actually delivered (§4). Lessons not delivered go back to the family.

## 2. Educator levels and class size

The eTutor level comes from the educator's EdNet marketplace tier, which is recalculated nightly from their appraisal
ranking and required courses:

| eTutor level | Marketplace tier | Max learners in a cohort |
|---|---|---|
| **Tier 1** | Platinum (top 3%) | **20** |
| **Tier 2** | Gold (top 10%) | **16** |
| **Tier 3** | Silver (top 20%), or not yet ranked | **14** |

- **Class size.** A cohort runs best with **5** learners up to the tier cap. A class below 5 can still open; the hub
  marks it, and IQSkool places learners in it from the catalogue.
- **Private and special-needs classes** always take one learner.
- **Locked terms.** The level is recorded on each place when it is bought, so a family's term is always paid out on the
  rules it was sold under, even if the educator's tier changes later.

## 3. Who brought the learner

Every place records its **origin** when it is requested:

| Origin | Meaning | How it happens in IQSkool |
|---|---|---|
| **Own** | The teaching educator brought this learner | The learner joined through one of the educator's **eTutor links**, or the family signed up through that educator's link |
| **Assigned** | IQSkool brought the learner to this educator | The family chose the class from IQSkool's **Find an eTutoring class** catalogue (`/parent/etutoring`) |
| **Registered only** | Another educator's link registered the family, but this educator teaches them | An assigned learner whose family signed up through a *different* educator's link (within 365 days) |

## 4. Shares by level

Shares are percentages of what the family pays for the delivered month:

| | **Tier 3** | **Tier 2** | **Tier 1** | Paid to |
|---|---|---|---|---|
| Max learners in a cohort | 14 | 16 | 20 | — |
| **Own learner** (taught by the educator who brought them) | **40%** | **45%** | **50%** | teaching educator |
| **Assigned learner** (placed by IQSkool) | **30%** | **35%** | **40%** | teaching educator |
| **Registered only: main plan** | **7%** | **9%** | **11%** | registering educator, first 2 paid months |
| **Registered only: eTutoring add-on** | **10%** | **12%** | **14%** | registering educator, first 2 paid months |

- **Whose tier applies.** The teaching educator's tier sets their own and assigned shares. The *registering* educator's
  tier sets the registered-only shares.
- **IQSkool's part.** IQSkool keeps the rest, and pays the registered-only add-on share and the bonus out of its part.
- **Editing.** Admins can change every number on `/admin/etutor-pricing`, within limits: a share at most 90%, and a
  teacher share plus the register share at most 90%.

### The monthly formula (per learner)

```
month price          = the place's monthly price (fixed when bought; includes any special-needs charge)
delivered            = min(lessons delivered in the month, lessons promised a month)
month gross          = month price × delivered ÷ lessons promised          (exact, see §9)
teacher              = month gross × teacher share (own or assigned, by the teacher's tier)
registering educator = month gross × register add-on share (registrar's tier)  — only in the learner's first 2 paid add-on months
IQSkool              = month gross − teacher − registering educator
back to the family   = month price − month gross                           (lessons not delivered)
```

The run happens on the **1st of each month for the month before** (`scripts/etutor-payouts.php`, cron 04:15), or finance
can start it from **Finance → Payouts**. It is safe to run twice: a place and month are only ever paid once.

### The main plan (registered only)

When a family registered through an educator's link pays for a **main plan**, that educator earns the register plan share
on the **first 2 paid months** for each learner:

```
share = plan amount × register plan % × (months credited ÷ plan months)
months credited = min(plan months, 2 − months already credited for this learner)
```

A 3-month plan bought in the first month credits 2 of its 3 months. A plan bought after the first two months credits
nothing. This share is booked when the plan is paid (it is not held in escrow, because the plan itself is not).

## 5. Worked examples

All amounts are per month unless stated.

**Example 1: Tier 1 educator, a full class of their own learners.**
A Tier 1 educator teaches a junior high cohort of 20 learners who all joined through their link. There are 8 lessons
promised and 8 delivered.
- Families pay 20 × ₦15,000 = **₦300,000**.
- The educator earns 50% = **₦150,000**. IQSkool keeps ₦150,000.

**Example 2: Tier 2 educator, a mixed class.**
A Tier 2 educator teaches a senior elementary cohort of 16 learners at ₦12,000: 6 are their own and 10 were placed by
IQSkool. Of the 10, 4 families signed up through a Tier 3 colleague's link and are in their first or second month.
- Own: 6 × ₦12,000 × 45% = ₦32,400.
- Assigned: 10 × ₦12,000 × 35% = ₦42,000.
- **The teaching educator earns ₦74,400.**
- The Tier 3 colleague (registered only): 4 × ₦12,000 × 10% = **₦4,800**, for these two months only.
- IQSkool: ₦192,000 − ₦74,400 − ₦4,800 = **₦112,800**.

**Example 3: a lesson was missed.**
A Tier 3 educator's own learner is in a junior high class at ₦15,000 with 4 lessons a month. Only 3 lessons are delivered.
- Month gross = ₦15,000 × 3 ÷ 4 = ₦11,250.
- The educator earns 40% = **₦4,500**.
- **₦3,750** goes back to the family as a refund.

**Example 4: the main plan, registered only.**
A family signs up through a Tier 3 educator's link and buys **Pro for 3 months (₦13,500)** in their first month. The
learner is taught by someone else, or not at all.
- The registering educator earns ₦13,500 × 7% × 2 ÷ 3 = **₦630**.
- If the family renews for 3 more months, the first 2 months are already used, so the educator earns ₦0.

**Example 5: private and special-needs classes.**
A special-needs private class for an elementary learner costs ₦40,000 + ₦20,000 = **₦60,000**.
- If the learner is a Tier 1 educator's own: 50% = **₦30,000**.
- If IQSkool assigned the learner: 40% = **₦24,000**.

**Example 6: the bonus.**
A Tier 2 educator reaches their **5th month** of eTutoring payouts. Their eTutoring payouts for that month total
₦150,000. Over those 5 months parents gave 12 ratings averaging 4.2 out of 5, which is 84%.
- The bonus is 50% × ₦150,000 = **₦75,000**, on top of that month's payout.
- At month 10 the same check runs again on months 6–10.

## 6. The bonus

> **Bonus payout: an additional 50% on every 5th month's payout for a parent rating above 70%.**

- **Ratings.** Parents rate each eTutoring class once a month on `/parent/etutoring` (1–5 stars). Each rating is
  stored in `en_etutor_ratings`.
- **When it runs.** In the monthly run, every educator whose number of months with eTutoring payouts is a multiple of 5
  (5, 10, 15 …) is checked.
- **The rule.** The average rating over those last 5 months, as a percentage of 5 stars, must be **at least 70%**, with
  at least **3 ratings**. The bonus is then **50% of that month's eTutoring payouts**.
- **How it's paid.** The bonus is a separate payout (source `bonus`) paid from IQSkool's revenue, and the educator is
  notified.
- **Settings.** The rule is in `config/payments.php` → `etutor_bonus` (`every_months`, `bonus_bps`, `min_rating_pct`,
  `min_ratings`).

## 7. From earned to paid

1. **Escrow.** The family's payment is held in escrow (`bil_escrow_holds`, unit = lesson). The share for each delivered
   month is released by the monthly run. Any shortfall becomes a refund request for finance.
2. **Payout created.** The run creates `en_payouts` rows, all `pending`:
   - `etutoring` for the teaching educator;
   - `referral` for the registering educator;
   - `bonus` for the bonus.
3. **Identity check (KYC).** The educator completes it once, on **Get paid** at `/teach/etutor` or `/tutor/payouts`.
   Finance verifies it on **Finance → Identity checks** (`/finance/kyc`). See §8.
4. **Bank account.** The educator saves their bank account and the bank confirms the account name. The account must be
   in the educator's own name: it has to match the legal name on their KYC.
5. **Approve, then send.** Finance approves pending payouts, then a **different** person sends them: one transfer per
   educator through Paystack Transfers, Kuda or a bank file. An educator who is not verified, whose account name doesn't
   match, or who is owed less than ₦1,000 waits for the next run. The amount stays owed to them.
6. **Fees.** IQSkool pays the transfer fees; they are not taken from the educator. See
   [paystack-integration.md §8.4](paystack-integration.md).

## 8. KYC: what is checked

| Item | Rule |
|---|---|
| Legal name | First and last name exactly as on the ID; it must match the bank account name (at least two words in common, any order, accents ignored) |
| Date of birth | 18 or older |
| ID | NIN or BVN (11 digits), international passport (a letter and 8 digits), driver's licence, or voter's card |
| Document | Photo or scan of the ID: JPEG, PNG or PDF, up to 5 MB |

- **Storage.** The ID number is stored only encrypted (the last 4 digits are shown). The document is an encrypted file
  in `storage/private/kyc`, outside the web root.
- **Review.** Only finance staff can download the document, and every download is written to the audit log. A reviewer
  cannot check their own identity. Rejecting needs a reason, which the educator sees and can fix before resubmitting.
- **Turning it off.** `KYC_REQUIRED=0` turns the KYC requirement off; only the bank account is then needed. Don't do this
  in production.
- **Automatic checks (later).** NIN or BVN lookups through a licensed identity provider can be added later without
  changing this flow. See [paystack-integration.md §8a](paystack-integration.md).

## 9. Rounding and records

- **Exact amounts.** Escrow releases are worked out on running totals (`escrow_value()`), so the released and refunded
  months of a place always add up exactly to what the family paid. Shares are rounded down to the kobo, and the
  remainder stays with IQSkool.
- **Fixed per place.** Each place keeps its own price, special-needs charge, origin, tier, teacher share, registering
  educator and their share (`en_etutor_subscriptions`). Admin price changes apply only to places requested afterwards.
- **First-month counters.** These are kept per family, learner and product in `en_etutor_referral_credits`, so the
  "first 2 months" can't be counted twice.
- **Ledger.** Every payout is in the ledger:
  - teacher shares: `escrow:held` → `payable:tutors` / `revenue:sales`;
  - register add-on shares and the bonus: `revenue:sales` → `payable:tutors`;
  - payment of a payout: `payable:tutors` → `cash:<provider>`.
- **Older classes.** Classes made before this price list (with no level band) keep the price their educator set and the
  flat 15% platform fee.

## 10. Decisions taken, to confirm

| # | Reading of the brief | Where to change |
|---|---|---|
| E-1 | "7 & 10%" (and 9 & 12%, 11 & 14%) means the registered-only share of the **main plan** and of the **eTutoring add-on** | `/admin/etutor-pricing` |
| E-2 | "First 2 months only" means the learner's first 2 **paid** months of each (plan and add-on) | `register_months` per tier |
| E-3 | "Every 5th month" is counted per educator, as months with eTutoring payouts; "+70% rating" means an average of at least 3.5 of 5 stars over those 5 months, with at least 3 ratings | `config/payments.php` → `etutor_bonus` |
| E-4 | Private and special-needs classes use the same own / assigned shares as cohorts | `etutor_share_terms()` |
| E-5 | The special-needs charge applies to private classes (a special-needs class is one-to-one) | `etutor_band_price()` |
