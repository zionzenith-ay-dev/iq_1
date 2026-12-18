# IQSkool — Resource Hub (eBooks, software and ed-tools; own and affiliate)

> Owner: Lead Product Developer + Content lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: the module that gives families, learners, teachers and schools trusted eBooks, eWorkbooks, software, ed-tools and kits — IQSkool's own and partner (affiliate) items — safely. Related: [ARCHITECTURE.md §8.7](./ARCHITECTURE.md) · [DATABASE.md §5.15](./DATABASE.md) · [API.md §8.16](./API.md) · [billing.md](./billing.md) · [safeguarding-and-child-safety.md](./safeguarding-and-child-safety.md)

## 1. What it offers

| Category | Own (IQSkool) | Affiliate (partner pick) |
|---|---|---|
| **eBooks and storybooks** | Read-along storybooks, revision guides, Q-Lang stories (Yoruba, Igbo, Hausa) | Published books from partner bookshops |
| **eWorkbooks** | Practice workbooks per StudyMate level and subject | — |
| **Software** | IQSkool tools (e.g. lesson planner, offline packs) | Learning, coding, design and office software |
| **Ed-tools** | Planners, maths and science tools | Partner tools for learners, parents and teachers |
| **Kits and devices** | — | Robotics and IoT kits for TechKids, devices |

## 2. Who sees what

| Person | Catalogue | Own items | Affiliate (partner) links |
|---|---|---|---|
| Visitor | Public catalogue and item pages | Details and price/plan | **Never** — disclosure only |
| Learner (any age) | **Only their library** (items granted to them) | Read/use in the library | **Never** — no shopping links for children |
| Guardian | Catalogue + child libraries | Buy or approve for a child | Yes, with disclosure, through the tracked click endpoint |
| Teacher / school admin | Catalogue + school library | Assign to classes (school licence) | Yes, with disclosure |

## 3. How items reach a learner

```text
Item published (safety + privacy review passed)
 → included in the learner's plan tier, bought by a guardian, licensed by the school, or free
 → guardian approves (for under-13s) → rs_library_items row → item appears in /library
 → reader (/library/read) or launcher (/library/tool) with licence key if needed
```

## 4. Affiliate policy (rules enforced in code and review)

1. **Adults only.** Affiliate links appear only to signed-in guardians, teachers and school admins (`rh_can_see_affiliate_links()`), never on learner screens, games or emails to children.
2. **Clear disclosure** next to every partner pick: "may earn IQSkool a commission at no extra cost to you" (FCCPC, ASA, FTC guidance).
3. **Safety and privacy review before listing:** age-appropriate content; for software/tools, the partner's privacy policy is checked (children's data, ads, NDPA/GDPR/COPPA compliance). Items that collect children's data without proper consent or show ads to children are rejected.
4. **Tracked without personal data:** clicks go through `/api/v1/resource-hub/affiliate-click`, which records item, partner, the adult's user ID, a random click token and a hashed IP, then redirects with the token. No child data is ever sent to partners.
5. **Contracts:** each partner has a signed agreement (commission, cookie window, payout terms, data terms) recorded in `rs_affiliate_partners`.
6. **No pay-to-rank:** ordering is editorial (relevance, quality, safety), not by commission.
7. **Reconciliation:** conversions arrive by partner report (CSV import) or postback webhook (`/webhooks/affiliate-postback`), are matched to click tokens, and are approved, paid or reversed in `rs_affiliate_conversions`; Finance reconciles monthly.

## 5. Own items

- Formats: EPUB (reader with read-aloud, offline download, light watermark), PDF workbooks, web apps, licence keys.
- Access: included in a plan tier (`included_in_tier`), sold one-off (`price_minor`), school-licensed or free.
- Content follows the [content guide](./content-guide.md) (review, licences, accessibility).

## 6. Data

Tables `rs_categories`, `rs_items`, `rs_affiliate_partners`, `rs_affiliate_clicks`, `rs_affiliate_conversions`, `rs_library_items`, `rs_licence_keys`, `rs_reading_progress` (migrations 163–170). DDL: [DATABASE.md §5.15](./DATABASE.md).

## 7. Pages and endpoints

| URL | Who | Step |
|---|---|---|
| `/resource-hub`, `/resource-hub/item` | Public catalogue (built) | 0.6 ✅ |
| `/library`, `/library/read`, `/library/tool` | Learners and adults | 2.7 |
| `/parent/library` | Guardians: approve and buy per child | 2.7 |
| `/admin/resource-hub`, `/admin/affiliates` | Staff: catalogue, reviews, partners, conversions | 2.7 |
| `/api/v1/resource-hub/*`, `/webhooks/affiliate-postback` | See [API.md §8.16](./API.md) | 2.7 |

## 8. Revenue

Own items: plan inclusion (value for Pro/Elite/Genius and School) and one-off sales. Affiliate items: commissions per the partner contract. Pricing of own one-off items and which items each plan includes: decision **D-14**; first affiliate partners: decision **D-15**.

## 9. Metrics

Items opened per active learner, minutes read, library items per child, guardian approvals, affiliate click-through and conversion rate (adults only), commission revenue, reported issues per 1,000 items.
