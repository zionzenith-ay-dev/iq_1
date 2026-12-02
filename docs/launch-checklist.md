# IQSkool — Launch Checklist

> Owner: Lead Product Developer · Last reviewed: 2026-11-18 · Status: Current
> Purpose: everything that must be true before charging customers (general availability, Monday 19 April 2027). Related: [release-management.md §8](./release-management.md) (every release) · [remaining-work.md](./remaining-work.md)

## Product

- [ ] All phase 0–1 "Must" requirements accepted (CLIENT_REQUIREMENTS.md §8)
- [ ] UAT signed off by parents, teachers and a school admin on low-end Android and 3G
- [ ] Closed beta exit criteria met (D30 retention ≥ 25%, mastery gains, no Sev-1 safety incident)

## Money

- [ ] Paystack live mode; settlement account verified
- [ ] Live price book matches [billing.md §1](./billing.md) (the only source: `database/seeds/reference/price_book.sql`, ADR-017)
- [ ] Receipts with VAT; refund policy published; reconciliation job running with zero differences

## Security and privacy

- [ ] Pen test highs fixed; secrets rotated; staff 2FA enforced
- [ ] DPIA approved; privacy notices (adults and children) published; consent flows tested
- [ ] NDPC registration completed if thresholds apply

## Safety

- [ ] DSL and deputy named; safeguarding queue staffed with SLAs
- [ ] Moderation filters live; report buttons everywhere

## Content

- [ ] MVP content reviewed by subject experts and licensed (done in draft: 30 full StudyMate subjects and 17 full TechKids courses; see a0_dev.md §2b step 1.1 for the rest)
- [ ] Offline packs built

## Operations

- [ ] SLO dashboards, monitoring, alerts and on-call rota live; status page live
- [ ] Backups verified by a restore test; rollback rehearsed
- [ ] Support team trained with macros; help centre published; WhatsApp support line ready

## Legal and marketing

- [ ] Terms, privacy, children's privacy, refunds, acceptable use published
- [ ] Trademark search for IQSkool done; new logo (D-12)
- [ ] Marketing claims checked against real data
- [ ] Play Store listing approved (Families policy)

## Sign-off

| Role | Name | Date |
|---|---|---|
| Founder / CEO | | |
| Lead Product Developer | | |
| Tech lead | | |
| DPO / DSL | | |
