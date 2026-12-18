# a0_saas_biz — The SaaS Business Guide (IQSkool edition)

> Owner: Founder / CEO + Lead Product Developer · Last reviewed: 2026-11-19 · Status: Current (replaces `new-saas-business-guide.md`)
> Purpose: the one guide to start, run and grow the company around this SaaS — company design, the operating rhythm, every department's manual, metrics, pricing, go-to-market, finance, legal, people, risk and the board — and **how each business process runs in the product as built**. Product and engineering work is in the companion guide [a0_saas_dev.md](./a0_saas_dev.md). Numbers live in [business-plan.md](./business-plan.md) and prices in [billing.md](./billing.md); this guide links to them and never restates them.

**Reading order.** Part 0 (how to use) → Part 2 (the brief) → Part 15 (how each process runs today) → the department manual you own (Part 5). Parts 6–13 are the reference; Part 16 is the prompt pack; Parts 17–19 are templates, calendars and checklists.

## Part 0. How to use this guide

### 0.1 The workflow

1. **Agree the briefs.** The business brief (Part 2) and the product brief ([a0_saas_dev.md](./a0_saas_dev.md) Stage 0) are filled on the same day and must agree on customers, modules, markets and prices.
2. **Design the company** (Part 3): entity, governance, divisions and who owns what at each stage.
3. **Install the operating system** (Part 4): the rhythm, goals, the KPI tree and decision rights.
4. **Map every process to the product** (Part 15): who does each step, which screen or job does it, and which measure tells you it works.
5. **Hand each department its manual** (Part 5) and run the BZ prompts (Part 16) in number order; each writes one doc into `docs/business/`.
6. **Run the stage playbook** (Part 14) for where the company is; do not start the next stage until its gate passes.
7. **Review monthly** with the monthly business review (17.2): KPIs against target, the risk register, and the open items in [remaining-work.md](./remaining-work.md).

### 0.2 How the two guides divide the work

| Question | Answered in a0_saas_dev.md | Answered here |
|---|---|---|
| What to build, in what order | Stages 0–10, a0_dev.md steps | — |
| Who does the work | Product roles inside the software | Departments, owners and decision rights |
| How work is done | Standing rules, CI, definition of done | Operating rhythm, policies, playbooks |
| How we know it works | Tests, accessibility, SLOs | KPIs, unit economics, customer health, financial close |
| Launch | Technical readiness (launch-checklist.md) | Commercial readiness (19.1) |
| Prompts | D01–D30, F01–F25, B01–B20, A01–A10, P0–P20 | BZ01–BZ45 |

### 0.3 Placeholders used in the prompts

| Placeholder | Meaning | IQSkool value |
|---|---|---|
| `{{SAAS_NAME}}` | Company and product name | IQSkool |
| `{{LEGAL_NAME}}` | Registered company | IQSkool Technologies Ltd (to confirm at registration) |
| `{{HQ}}` | Head office | Lagos, Nigeria |
| `{{MARKETS}}` | Launch markets, then expansion | Nigeria (NGN) first; Ghana, Kenya and the diaspora later (prices: decision D-02) |
| `{{SEGMENTS}}` | Customer segments | Families (B2C), schools and clubs (B2B), teachers and tutors (prosumer), sponsors and partners (B2B2C) |
| `{{ICP}}` | Ideal first customer | Private school in Lagos, Abuja or Port Harcourt, 300–1,500 learners, owner-led |
| `{{MODEL}}` | Revenue model | Prepaid plans per learner and per family, school licences per learner per year, Teacher Pro, EdNet courses per term, Resource Hub one-offs, live-tutoring commission, Olympiad entries and sponsorship |
| `{{STAGE}}` | Company stage | Stage 2: MVP and pilots (Part 14) — GA planned 1 January 2027 |
| `{{NORTH_STAR}}` | North Star metric | Weekly active learners who complete at least 3 learning activities |
| `{{CURRENCY}}` | Reporting currency | NGN (USD for investors) |

## Part 1. The business doc file structure

All business docs live in `docs/business/` (index: [business/README.md](./business/README.md)); the few company-wide ones already written live in `docs/`. Every doc has one owner, a review cadence and a "Last reviewed" date.

### 1.1 What exists today and where

| Doc | Purpose | Owner | Status |
|---|---|---|---|
| [business-plan.md](./business-plan.md) | The numbers: revenue model, scenarios, unit-economics targets, costs, marketing plan | CEO / Finance | Current (planning assumptions) |
| [ceo-roadmap.md](./ceo-roadmap.md) | Five-year direction, operating rhythm, delegation, controls, hiring triggers, first 100 days | CEO | Current |
| [bipnov-vs-iqskool.md](./bipnov-vs-iqskool.md) | Group view: costs, revenue, value and shared services with Bipnov | CEO / Finance | Planning |
| [saas-review.md](./saas-review.md) | Honest review and readiness rating by layer | Lead Product Developer | Updated at each phase gate |
| [remaining-work.md](./remaining-work.md) | Open client decisions and non-engineering work | Lead Product Developer | Weekly |
| [launch-checklist.md](./launch-checklist.md) | Go-live checklist (product, money, safety, operations, legal) | Lead Product Developer | Before GA |
| [OPERATIONS.md](./OPERATIONS.md) | Operations model: stages, functions, pipelines, runbooks | Operations | Current |
| [billing.md](./billing.md) | Price book, prepaid terms, checkout, tutoring fees and royalties | Finance + Tech lead | Current |
| [functionality-summary.md](./functionality-summary.md) | What customers can use today (generated) | — | Generated |
| `business/*` | The BZ docs below, one by one | Per doc | See business/README.md |

### 1.2 The BZ docs (written by the prompts in Part 16)

| Group | File | Purpose | Owner | Review | Prompt |
|---|---|---|---|---|---|
| Strategy | `00-business-brief.md` | One-page truth about the business (Part 2) | CEO | Quarterly | BZ01 |
| Strategy | `strategy/vision-mission-values.md` | Why we exist, where we are going, how we behave | CEO | Yearly | BZ02 |
| Strategy | `strategy/market-and-competition.md` | TAM/SAM/SOM, competitors, positioning | CEO / Product | Half-yearly | BZ03 |
| Strategy | `strategy/business-model.md` | Revenue lines, cost structure, unit economics logic (numbers from business-plan.md) | CEO / Finance | Half-yearly | BZ04 |
| Strategy | `strategy/annual-plan.md` + `okrs.md` | Yearly goals, quarterly OKRs per department | CEO | Quarterly | BZ05 |
| Company | `company/org-design.md` | Divisions, departments, reporting lines by stage | CEO / People | Half-yearly | BZ06 |
| Company | `company/raci-and-decision-rights.md` | Who decides, who is consulted, approval limits | CEO | Yearly | BZ07 |
| Company | `company/operating-rhythm.md` | Meetings, reviews, reports and owners | COO | Yearly | BZ08 |
| Company | `company/kpi-tree.md` | North Star and drivers by department (events: tracking-plan.md) | COO / Data | Quarterly | BZ09 |
| Company | `company/policies-index.md` | Every policy, owner and review date (Part 12) | COO / Legal | Yearly | BZ10 |
| Departments | `departments/<dept>.md` | One playbook per department (Part 5) | Department head | Quarterly | BZ11–BZ30 |
| Finance | `finance/financial-model.xlsx` + `.md` | Three-statement model and scenarios; feeds business-plan.md | Finance | Monthly | BZ31 |
| Finance | `finance/budget.md` | Budget by department and month | Finance | Monthly | BZ32 |
| Finance | `finance/pricing-rules.md` | Discount and approval rules (prices themselves: billing.md) | CEO / Finance | Quarterly | BZ33 |
| Finance | `finance/month-end-close.md` | Close checklist, Paystack reconciliation, revenue recognition | Finance | Monthly | BZ34 |
| GTM | `gtm/icp-and-personas.md`, `gtm/messaging-and-positioning.md` | Who buys and uses; promise, proof, objections | Marketing | Half-yearly | BZ35 |
| GTM | `gtm/launch-plan.md` | Waves, channels, pilots, targets | Marketing / Sales | Per launch | BZ36 |
| GTM | `gtm/sales-playbook.md` | Stages, scripts, proposals, pilot terms | Sales | Quarterly | BZ37 |
| Customers | `customers/success-playbook.md`, `customers/support-policy.md` | Onboarding, health score, renewals; channels and response targets | CS / Support | Quarterly | BZ38 |
| Legal | `legal/compliance-register.md`, `legal/privacy-programme.md`, `legal/contracts-register.md` | Laws and filings; data inventory and rights requests; contracts and notice dates | Legal / DPO | Quarterly | BZ39 |
| People | `people/handbook.md`, `people/hiring-plan.md`, `people/levels.md` | How we work; who we hire and when | People / CEO | Quarterly | BZ40 |
| Risk | `risk/risk-register.md`, `risk/business-continuity.md` | Top risks and controls; what we do when people, systems or money fail | COO | Monthly | BZ41 |
| Board | `board/board-pack-YYYY-QN.md`, `board/investor-update-YYYY-MM.md` | Quarterly board pack; monthly investor update | CEO | Quarterly / monthly | BZ42 |
| Funding | `board/data-room-index.md` | Everything an investor asks for | CEO / Finance | Before a raise | BZ43 |
| Review | `strategy/business-review-YYYY-MM.md`, yearly refresh | Monthly business review; yearly strategy refresh | COO | Monthly / yearly | BZ44–BZ45 |

### 1.3 Rules that keep business docs reliable

- **One owner, one date.** A doc not reviewed for two cycles is marked *Stale* in the monthly review.
- **One source per number.** Revenue, customers and renewals come from the billing system (`bil_*` tables, Paystack) and the metrics handbook (Part 6); prices from the price book (billing.md); plan numbers from business-plan.md. Other docs link; they do not copy.
- **Decisions are written down.** Anything above a department head's limit gets a decision record (17.10); product and technology decisions get an ADR in `docs/decisions/`.
- **Plain English**, tables for anything with more than three attributes, the "so what" at the top.
- **No secrets or personal data** in shared docs; bank details, salaries and personal data stay in finance and HR systems with access control.

## Part 2. The business brief

### 2.1 Template

| # | Section | What to write |
|---|---|---|
| 1 | Company | Legal name, country, founding date, founders and roles |
| 2 | Mission | Who we help and the change we make, in one sentence |
| 3 | Customer problem | The frequent, expensive problem, with evidence |
| 4 | Segments and ICP | Who pays, who uses, the ideal first customer |
| 5 | Solution and modules | What each segment gets; the "aha" moment |
| 6 | Why now | Shifts that open the door |
| 7 | Market size | TAM, SAM, SOM, bottom-up |
| 8 | Competition and alternatives | Competitors, substitutes, "do nothing"; our edge |
| 9 | Business model | Revenue lines and who pays (prices: link the price book) |
| 10 | Go-to-market | Channels, sales motion, first 100 customers |
| 11 | Unit economics targets | Link the financial plan |
| 12 | Team and hiring | Today and the next five hires |
| 13 | Funding and runway | Cash, burn, runway, next raise |
| 14 | Milestones | Five dated milestones |
| 15 | Risks | Top five and how each is handled |
| 16 | Legal and compliance | Licences, data protection, sector rules |
| 17 | North Star and KPIs | The one metric and its drivers |
| 18 | Long-term shape | The company in 5–10 years |

### 2.2 IQSkool brief

| # | Section | IQSkool |
|---|---|---|
| 1 | Company | IQSkool, Lagos, Nigeria (entity details at registration). Founders: CEO (product and growth), CTO (engineering and data), Head of Learning (curriculum and safeguarding). |
| 2 | Mission | Help every African child learn, practise, compete and grow — and help every educator teach better — in one safe account. |
| 3 | Customer problem | Parents pay for lessons, past questions and tutoring from many sources and still can't see progress; teachers lose hours to marking and planning; schools can't show learning outcomes to parents. Evidence: [CLIENT_REQUIREMENTS.md](./CLIENT_REQUIREMENTS.md) and pilot interviews (to record in BZ03). |
| 4 | Segments and ICP | **Families** (parents of 5–18 year olds, urban). **Schools and clubs** (ICP above). **Teachers and tutors** (EdNet, tutor marketplace). **Sponsors** (Olympiad). |
| 5 | Solution and modules | StudyMate (subjects by level, lessons, practice, mastery), TechKids (coding and digital-skills courses by age and tier), ExamPrep (WAEC, NECO, JAMB, BECE, Common Entrance and more), MindGames (chess and learning games), Olympiad (competitions), EdNet (courses, appraisal, tools for educators), Resource Hub (eBooks and software). Built today: [functionality-summary.md](./functionality-summary.md). Aha moment: a parent sees a progress report with strengths, focus topics and the next step within the first week. |
| 6 | Why now | Cheaper smartphones and data; computer-based exams; affordable self-hosted AI; families spending on supplementary learning; schools competing on results. |
| 7 | Market size | Bottom-up sizing in BZ03 (urban private schools and families with children 5–18). |
| 8 | Competition | Single-exam apps, offline coding schools, WhatsApp tutor groups, printed past questions, global platforms without local curricula. Edge: local curricula, one family account across modules, children's safety by design, works on low data, teacher tools. |
| 9 | Business model | Prepaid terms (3, 6 or 12 months; −10% / −20%), no auto-renewal (ADR-020): learner plans (Pro, Elite, Genius), Family and Family Plus, School per learner per year, Teacher Pro, EdNet courses per term, Resource Hub one-offs, live-tutoring platform fee (15–25% by tutor tier) and StudyMate royalties to top tutors, Olympiad entries and sponsorship. Free: one taster topic per subject and Module 1 per course (ADR-019). Amounts: [billing.md](./billing.md). |
| 10 | Go-to-market | Schools first (each brings hundreds of families), then families through schools, referrals, WhatsApp communities and exam-season campaigns; Olympiad as the national brand moment; tutors through the marketplace. |
| 11 | Unit economics targets | [business-plan.md §3](./business-plan.md) (gross margin, CAC, LTV:CAC, payback, churn targets). |
| 12 | Team and hiring | [CLIENT_REQUIREMENTS.md §15](./CLIENT_REQUIREMENTS.md) and the hiring triggers in [ceo-roadmap.md §5](./ceo-roadmap.md). |
| 13 | Funding and runway | Finance records actuals in `finance/financial-model` (BZ31); the board pack reports them. |
| 14 | Milestones | Build and launch steps: [a0_dev.md §2](./a0_dev.md) (GA 1 January 2027). Commercial: base case month 12 after GA in business-plan.md §3. |
| 15 | Risks | School sales cycles (sell in term breaks; pilots before term); a child-safety incident (SG rules, DSL, Part 5.12); collecting school payments (termly prepay, invoices, Paystack); content quality (subject-expert review — remaining-work.md #8); key-person risk (documented processes). Full register: BZ41. |
| 16 | Legal and compliance | Company and tax registration; NDPA 2023 (and NDPC registration if thresholds apply); parental consent for minors; Terms, Privacy, Children's Privacy, Refunds and Acceptable Use (`/legal/*`, legal review pending); school data-processing agreement; trademark; competition rules. |
| 17 | North Star and KPIs | North Star above. Drivers: activation in 7 days, weekly report opens, school seat use, paid conversion, term renewal rate, net revenue retention. |
| 18 | Long-term shape | The default learning account for African families and schools in several countries ([ceo-roadmap.md §1](./ceo-roadmap.md)). |

## Part 3. Company design: structure, divisions and governance

### 3.1 Legal and governance set-up (do this before the first customer)

| Item | What | IQSkool example |
|---|---|---|
| Entity | Private limited company; holding company abroad only if investors require it | IQSkool Technologies Ltd (Nigeria); Delaware holding later if US investors need it |
| Founders' agreement | Roles, equity, 4-year vesting with 1-year cliff, IP assignment, leaver terms | Signed before any code is shared |
| Cap table | Founders, option pool (10–15%), investors; kept in one tool | Option pool 12% |
| Board | Founders + 1 investor + 1 independent after seed | Quarterly meeting; minutes kept |
| Bank and payments | Business bank account, payment provider, accounting software from day one | Business account, Paystack, cloud accounting |
| Tax | Tax ID, VAT registration, payroll tax, withholding tax | TIN, VAT (7.5%), PAYE, WHT on vendor payments |
| IP | Trademarks, domain names, code ownership | IQSkool and Olympiad marks; .com and .ng domains |
| Insurance | Professional indemnity, cyber, directors and officers (after seed) | Cyber cover before storing school data |

### 3.2 The company map: divisions and departments

Every SaaS, whatever its size, has the same **five divisions**. At the start one person covers several departments; the work still exists and must have an owner.

| Division | Departments | What it produces |
|---|---|---|
| **1. Executive** | CEO office and strategy, investor relations, board, PMO | Direction, plans, money raised, decisions |
| **2. Product and Technology** | Product management, engineering, design and research, data and analytics, IT and security, QA | The product, its quality and its data |
| **3. Go-to-Market (Revenue)** | Marketing, sales, partnerships and business development, revenue operations, community and events | Demand, customers, revenue |
| **4. Customer and Content (Delivery)** | Customer success, customer support, content and curriculum (domain operations), trust and safety | Value delivered, retention, safe use |
| **5. Corporate (Operations)** | Finance, legal and compliance, people and HR, operations, admin and procurement | Money, people, contracts, controls |

### 3.3 Who owns what at each stage

| Department | Stage 1–2 (2–6 people) | Stage 3 (7–25) | Stage 4 (26–100) | Stage 5 (100+) |
|---|---|---|---|---|
| Strategy, board, fundraising | CEO | CEO | CEO + Chief of Staff | CEO + Strategy team, IR |
| Product management | CEO | Head of Product | Product managers per module | CPO, group PMs |
| Engineering | CTO | CTO + 3–8 engineers | Engineering managers per team | VP Engineering, platform teams |
| Design and research | CTO / contractor | Product designer | Design team | Design system team, research ops |
| Data and analytics | CTO | Analyst (part-time) | Data team | Data platform + BI |
| IT and security | CTO | Engineer on rotation | Security lead | CISO, security team |
| Marketing | CEO | Growth marketer | Brand, content, performance, lifecycle | CMO |
| Sales | CEO | Sales lead + 1–2 reps | Sales manager, reps, SDRs | VP Sales, regions |
| Partnerships | CEO | CEO | Partnerships manager | Partnerships team |
| Revenue operations | CEO | Sales lead | RevOps analyst | RevOps team |
| Community and events | Head of Learning | Community manager | Events team | Events and community team |
| Customer success | Founders | CSM | CS team by segment | VP Customer |
| Customer support | Everyone, on rota | Support lead | Support team, tiers 1–2 | Support operations |
| Content and curriculum | Head of Learning | Content team | Content producers per module | Academic board, content ops |
| Trust and safety | Head of Learning | Safeguarding officer | T&S team | T&S + policy |
| Finance | CEO + outsourced bookkeeper | Finance manager (part-time) | Finance team, FP&A | CFO |
| Legal and compliance | Outsourced lawyer | Outsourced + DPO (part-time) | Legal counsel | General Counsel |
| People and HR | CEO | Ops/People generalist | People team | CPO (People) |
| Operations and admin | CEO | Ops generalist | Operations manager | COO |

### 3.4 Decision rights and approval limits

Write these down on day one. Change them only by board or CEO decision record.

| Decision | Proposes | Decides | Must consult | Informed |
|---|---|---|---|---|
| Company strategy, annual plan, budget | CEO | Board | Leadership team | All staff |
| Raise money, issue shares or options | CEO | Board (and shareholders where the law requires) | Lawyer, finance | Investors |
| New hire inside the approved plan | Department head | Department head + CEO | People | Team |
| Hire outside the plan | Department head | CEO | Finance | Board (quarterly) |
| Spend inside budget up to `{{LIMIT_1}}` (IQSkool ₦500k) | Anyone with budget | Department head | — | Finance |
| Spend up to `{{LIMIT_2}}` (₦5m) | Department head | CEO | Finance | — |
| Spend above `{{LIMIT_2}}` or any multi-year contract | CEO | Board | Finance, Legal | — |
| Price list changes | Product / Sales | CEO | Finance, CS | All customer-facing staff |
| Discounts above the pricing book | Sales | CEO (above 20%), Sales lead (10–20%) | Finance | — |
| Refunds | Support | Support lead (up to one month), Finance (more) | — | — |
| Product roadmap (quarter) | Product | CEO + CTO | Sales, CS, Support, Content | All staff |
| Release to production | Engineering | Engineering lead | QA | Support, CS |
| Feature switch on for all users | Product | Product + Engineering lead | Support, Marketing | All staff |
| Child safety incident response | T&S | Safeguarding officer (immediately) | CEO, Legal | Board if serious |
| Data breach notification | Security / DPO | CEO | Legal | Regulator within 72 hours; affected users |
| Payments out (bank) | Finance | Two signatories (four-eyes) | — | CEO |

### 3.5 RACI for the core company processes

R = does the work, A = accountable (one only), C = consulted, I = informed.

| Process | CEO | Product | Eng | Marketing | Sales | CS | Support | Content | Finance | Legal | People |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Annual plan and OKRs | A | R | R | R | R | R | R | R | R | C | R |
| Pricing and packaging | A | R | C | C | R | C | I | I | R | C | I |
| Product launch | I | A | R | R | R | R | R | R | I | C | I |
| New school deal | I | I | I | C | A/R | C | I | I | C | C | I |
| School onboarding | I | C | C | I | C | A/R | C | R | I | I | I |
| Renewal and expansion | I | I | I | I | C | A/R | C | I | C | I | I |
| Monthly close | I | I | I | I | C | C | I | I | A/R | I | I |
| Hiring | C | R | R | R | R | R | R | R | C | I | A |
| Data protection request | I | I | R | I | I | C | R | I | I | A | I |
| Incident (outage) | I | C | A/R | C | I | R | R | I | I | C | I |
| Board pack | A/R | R | R | R | R | R | I | R | R | C | R |

## Part 4. The company operating system

### 4.1 The operating rhythm

| Cadence | Meeting or report | Who | Length | Output |
|---|---|---|---|---|
| Daily | Team stand-up (per team) | Each team | 15 min | Blockers cleared, today's priorities |
| Daily | Metrics glance (dashboard) | Leaders | 5 min | Anomalies flagged in the leadership channel |
| Weekly | Leadership meeting | Department heads | 60 min | KPI scorecard, decisions, risks, hiring |
| Weekly | Pipeline review | Sales, CS, Marketing | 45 min | Deals moved, forecasts, at-risk renewals |
| Weekly | Product and support triage | Product, Support, CS, Eng | 30 min | Bugs and requests prioritised |
| Weekly | Safety review (EdTech) | T&S, Support, Content | 30 min | Reports, actions, trends |
| Fortnightly | Sprint review and planning | Product, Eng, Design | 60 min | Shipped work demoed; next sprint agreed |
| Monthly | Monthly business review (MBR) | Leadership | 2 h | Template 17.2: KPIs, finance, people, risks, decisions |
| Monthly | Month-end close | Finance | 5 working days | Closed books, management accounts |
| Monthly | Investor update | CEO | — | Template 17.4 |
| Monthly | All-hands | Everyone | 45 min | Wins, numbers, priorities, Q&A |
| Quarterly | OKR planning and review | Leadership, then teams | 1 day | Scored OKRs; next quarter's OKRs |
| Quarterly | Board meeting | Board | 3 h | Board pack (template 17.3); resolutions |
| Quarterly | Business reviews with top customers (QBR) | CS, Sales | 60 min each | Value report, renewal and expansion plan |
| Quarterly | Access review and policy check | Security, Legal | 2 h | Access removed; policies updated |
| Half-yearly | Performance and pay review | People, managers | 2 weeks | Reviews, promotions, pay changes |
| Yearly | Strategy offsite and annual plan | Leadership, board | 2 days | Strategy, annual plan, budget, hiring plan |
| Yearly | Audit, tax filings, statutory returns | Finance, Legal | — | Audited accounts; filings done on time |
| Yearly | Business continuity test | COO | Half day | Restore and recovery proven |

### 4.2 Goals: from vision to tasks

| Level | Horizon | Owner | Example (IQSkool) |
|---|---|---|---|
| Vision | 10 years | CEO | The default learning account for African families and schools |
| Strategy | 3 years | CEO + board | Win private secondary schools in Nigeria, then expand to Ghana and Kenya |
| Annual goals (3–5) | 1 year | Leadership | Base-case MRR at month 12 after GA (business-plan.md §3); 40 paying schools; first national Olympiad |
| OKRs | Quarter | Each department | O: Make schools succeed in their first term. KR1: 90% of seats activated in 30 days. KR2: 80% of teachers use EdNet weekly. KR3: zero P1 incidents in exam weeks |
| Projects | Weeks | Team leads | School onboarding wizard; parent weekly report |
| Tasks | Days | Individuals | Tracked in the project tool, linked to the project |

Rules: 3–5 objectives per department per quarter at most; key results are numbers; 70% achieved is a good score for a stretch OKR; committed OKRs (compliance, safety, uptime) must hit 100%.

### 4.3 The KPI tree

```text
North Star: weekly active learners with 3+ completed activities
├── Acquisition      → new sign-ups, school demos booked, cost per sign-up (Marketing, Sales)
├── Activation       → % new learners with 3 activities in 7 days; % school seats activated in 30 days (Product, CS)
├── Engagement       → weekly active learners, parent report opens, teacher weekly use (Product, Content)
├── Monetisation     → paid conversion, ARPA, Olympiad entries, sponsorship revenue (Sales, Marketing)
├── Retention        → logo churn, net revenue retention, family monthly churn (CS)
├── Quality          → uptime, P1 incidents, support CSAT, content error rate, safety reports closed in 24h (Eng, Support, Content, T&S)
└── Efficiency       → gross margin, CAC payback, burn multiple, revenue per employee (Finance)
```

Every metric has: one owner, a definition in the metrics handbook (Part 6), a source (system and query), a target and a review cadence.

### 4.4 Communication rules

- **Write first.** Proposals and decisions are written (one page) before meetings. Meetings decide; documents inform.
- **Channels:** company-wide announcements; leadership; one per team; one for incidents; one for customer escalations; one for safety (restricted).
- **Response times:** urgent incident (call or page) immediately; customer escalation within 2 hours; internal messages within 1 working day.
- **Customer data never in chat.** Link to the record in the admin system instead.

## Part 5. Department operating manuals

Every department manual has the same ten parts so anyone can read any department: **1. Mission · 2. Owner and team · 3. KPIs and targets · 4. Rhythm · 5. Core processes · 6. Tools · 7. Docs it owns · 8. First 90 days · 9. When to hire · 10. Checklist.** The prompts BZ11–BZ30 (Part 16) write each manual in full for a new SaaS. Below is the ideal content for each, with IQSkool targets.

### 5.1 Executive office: CEO, strategy and the board

| Part | Content |
|---|---|
| Mission | Set direction, raise and allocate money, build the leadership team, keep the company alive and honest. |
| Owner | CEO (Chief of Staff from Stage 4). |
| KPIs | ARR growth vs plan; runway ≥ 12 months; annual goals on track; key hires made on time; board and investor satisfaction; employee engagement ≥ 75%. |
| Rhythm | Weekly leadership; monthly MBR and investor update; quarterly board and OKRs; yearly strategy offsite. |
| Core processes | Strategy and annual planning; OKRs; capital allocation (budget by department); fundraising; board management; leadership hiring; culture and values; crisis leadership; major partnerships. |
| Tools | Docs, financial model, cap table tool, data room, CRM (for investors), metrics dashboard. |
| Docs owned | Business brief, vision/mission/values, strategy, annual plan, OKRs, board packs, investor updates, decision records. |
| First 90 days | Fill the business brief; set the decision rights (3.4); install the operating rhythm (4.1); first board meeting; publish the annual goals; hire the first two leaders the plan needs. |
| When to hire | Chief of Staff at ~40 people or when the CEO spends more than 30% of the week on coordination. COO when operations take the CEO away from customers and investors. |
| Checklist | Runway checked monthly · Board pack sent 5 days before the meeting · Investor update by the 10th · Every leader has written OKRs · Risk register reviewed monthly · Values used in hiring and reviews. |

### 5.2 Product management

| Part | Content |
|---|---|
| Mission | Decide what to build and why, so the product solves real customer problems and moves the North Star. |
| Owner | CEO at first; Head of Product from Stage 3; a PM per module from Stage 4. |
| KPIs | North Star; activation rate (IQSkool: 60% of new learners do 3 activities in 7 days); feature adoption 30 days after release; roadmap delivery vs plan; customer-reported problem resolution; NPS. |
| Rhythm | Weekly customer interviews (at least 3); weekly triage; fortnightly sprint planning and review; monthly product review; quarterly roadmap. |
| Core processes | Discovery (interviews, data, support themes) → problem brief → prioritisation (RICE: reach × impact × confidence ÷ effort) → product requirements (PRD, one page) → design → build with Eng → release with feature switch → launch with Marketing, CS and Support → measure → iterate or remove. Also: pricing and packaging (with Finance), product analytics, release notes, beta and early-access programmes. |
| Tools | Product analytics, feedback board, roadmap, design tool, project tool, feature switches (admin). |
| Docs owned | Product brief, PRDs, roadmap, value pathways, release notes, changelog, feature switch register. |
| First 90 days | 30 customer interviews per segment; define the activation event; instrument the funnel; publish the next-quarter roadmap; set up the feedback loop from Support and Sales. |
| When to hire | First PM when the founders cannot keep up with discovery and specs (usually 5+ engineers). One PM per 5–8 engineers. |
| Checklist | Every feature has a problem brief and a success metric · Every release has release notes and support notes · Feature adoption checked at 30 days · Features nobody uses are removed or fixed. |

### 5.3 Engineering

| Part | Content |
|---|---|
| Mission | Build and run a reliable, secure, fast product, and ship small changes often. |
| Owner | CTO; engineering managers from Stage 4. |
| KPIs | Deployment frequency (daily is the goal); lead time for changes (< 2 days); change failure rate (< 15%); time to restore (< 1 hour); uptime (99.9%); P1 incidents per quarter; test suite green; security findings fixed within SLA. |
| Rhythm | Daily stand-up; fortnightly sprint; weekly on-call hand-over; monthly tech-debt and dependency review; quarterly architecture review and disaster-recovery test. |
| Core processes | Everything in [a0_saas_dev.md](./a0_saas_dev.md): standing rules, build stages, definition of done, code review, CI/CD, releases with feature switches, on-call, incident management, postmortems, security patching, backups. |
| Tools | Git host, CI/CD, error tracking, uptime monitoring, logs, project tool, password manager, cloud console. |
| Docs owned | Every build doc in [a0_saas_dev.md §3.1](./a0_saas_dev.md) (architecture, database, API, QA, deployment, DevOps, runbooks). |
| First 90 days | a0_saas_dev.md Stages 1–5; CI green; staging and production; backups with a restore test; monitoring with alerts to a person; on-call rota. |
| When to hire | When the roadmap is blocked by engineering capacity for two quarters in a row. Add an engineering manager at 6–8 engineers; a dedicated SRE/platform engineer at ~15. |
| Checklist | a0_saas_dev.md §9.3 definition of done on every change · Restore test monthly · Dependencies updated monthly · Postmortem within 5 days of every P1 · No one has production access they do not need. |

### 5.4 Design and user research

| Part | Content |
|---|---|
| Mission | Make the product easy, accessible and pleasant, and bring the user's voice into every decision. |
| Owner | Product designer (contractor at first); Head of Design at Stage 4. |
| KPIs | Task success rate in usability tests (≥ 85%); time to first value; accessibility issues open; design system coverage; satisfaction (CSAT) on new flows. |
| Rhythm | Weekly design critique; usability test every sprint with 5 users; monthly accessibility audit of new screens. |
| Core processes | Research plan → interviews and usability tests → journey maps → wireframes → prototypes → tested designs → handover with specs → design QA on staging. Maintain the brand and design system. |
| Tools | Design tool, prototype tool, research repository, screen recording (with consent). |
| Docs owned | Brand and design system, personas (with Marketing), journey maps, research repository. |
| First 90 days | Design system v1 (colours, type, components); journey map per segment; test onboarding with 10 users per segment. |
| When to hire | First designer when engineers wait for designs or ship inconsistent screens. Researcher at Stage 4. |
| Checklist | Every new flow tested with real users before full release · WCAG 2.2 AA on every screen · Children's screens tested with children (with parental consent). |

### 5.5 Data and analytics

| Part | Content |
|---|---|
| Mission | Give every team trusted numbers fast, and turn data into decisions. |
| Owner | CTO at first; data analyst from Stage 3; Head of Data at Stage 4. |
| KPIs | Dashboard freshness (daily); metric definitions documented (100% of KPIs); time to answer a business question (< 2 days); data quality incidents. |
| Rhythm | Daily data checks; weekly KPI scorecard for leadership; monthly MBR data pack. |
| Core processes | Tracking plan (event names and properties, agreed with Product); data pipeline (product database → reporting tables); KPI definitions (Part 6); dashboards per department; experiments (A/B tests with a written hypothesis); privacy (minimise and anonymise, no children's data in third-party analytics). |
| Tools | Read replica or warehouse, BI tool, product analytics, spreadsheet. |
| Docs owned | Metrics handbook (Part 6), tracking plan, dashboard catalogue, experiment log. |
| First 90 days | Define the North Star and the KPI tree; build the leadership scorecard; build the activation funnel. |
| When to hire | First analyst when leaders wait more than a week for answers, or at ~15 people. |
| Checklist | One definition per metric · Every dashboard has an owner · Personal data access logged and minimised. |

### 5.6 IT, security and infrastructure

| Part | Content |
|---|---|
| Mission | Keep systems, devices and data safe and available, and pass every customer's security review. |
| Owner | CTO; security lead from Stage 4; CISO at Stage 5. |
| KPIs | Critical vulnerabilities open > 7 days (0); staff with 2FA (100%); devices encrypted (100%); access reviews done on time; security questionnaires answered in < 5 days; backup restore success (100%). |
| Rhythm | Weekly vulnerability scan review; monthly patching; quarterly access review and phishing test; yearly penetration test and incident drill. |
| Core processes | Joiner/mover/leaver access; password manager and 2FA everywhere; device management; vendor security review; threat model per major feature; vulnerability management; incident response; backups and disaster recovery; security awareness training; customer security questionnaires and trust page. |
| Tools | Password manager, single sign-on, device management, vulnerability scanner, secrets manager, logging. |
| Docs owned | Security policy, incident response plan, access control policy, asset register, vendor register (security part), trust page. |
| First 90 days | 2FA everywhere; password manager; asset and vendor list; backups tested; incident plan written; trust/security page published. |
| When to hire | Security lead when enterprise or school-group customers send security reviews every month, or at ~50 people. |
| Checklist | Leaver access removed the same day · No shared accounts · Secrets never in code or chat · Pen-test findings fixed by severity SLA. |

### 5.7 Marketing

| Part | Content |
|---|---|
| Mission | Make the right people know, trust and choose us, and fill the funnel at an affordable cost. |
| Owner | CEO at first; growth marketer at Stage 3; Head of Marketing / CMO later. |
| KPIs | Sign-ups and qualified leads (MQLs) vs target; cost per sign-up and per lead; CAC by channel; website conversion; brand search volume; email engagement; share of pipeline from marketing; content output. IQSkool: 5,000 family sign-ups and 120 school demos a quarter by month 12. |
| Rhythm | Weekly channel performance; monthly campaign review; quarterly brand and messaging review; seasonal calendar (back to school, exam season, Olympiad season, holidays). |
| Core processes | **Positioning and messaging** (with Product). **Brand** (identity, voice, assets). **Content and SEO** (guides, past-question explainers, blog, video). **Performance marketing** (paid social, search, with daily budget caps). **Lifecycle** (onboarding emails, nudges, win-back, referral programme). **Community** (WhatsApp/Telegram groups, parent and teacher communities). **PR and influencers.** **Events and field marketing** (school owner breakfasts, education fairs). **Product marketing** (launches, sales collateral, case studies). |
| Tools | Website CMS, analytics, email/SMS/WhatsApp platform, social scheduler, ad managers, design tool, CRM. |
| Docs owned | ICP and personas, messaging and positioning, brand guide (with Design), marketing calendar, campaign briefs, case studies, launch plans. |
| First 90 days | Messaging tested with 20 customers; website converting; three channels tested with small budgets; referral programme live; first case study from a pilot school. |
| When to hire | First marketer when founders have proven one repeatable channel. Specialists (content, performance, lifecycle) once each channel spends or produces enough to need a full-time owner. |
| Checklist | Every campaign has a brief, budget cap, target and end date · Claims are true and provable · Children are never targeted with ads · Consent for every message list. |

### 5.8 Sales

| Part | Content |
|---|---|
| Mission | Turn interest into paying customers on fair terms, and forecast revenue accurately. |
| Owner | CEO (founder-led sales) until ~₦10m ARR; sales lead at Stage 3; VP Sales at Stage 4–5. |
| KPIs | New ARR vs quota; pipeline coverage (3× quota); win rate (IQSkool: 30% of demos); sales cycle length (schools: < 45 days); average deal size; forecast accuracy (±10%); discount rate; collection on time. |
| Rhythm | Daily prospecting block; weekly pipeline review and forecast; monthly win/loss review; quarterly territory and quota planning. |
| Core processes | Lead → qualify (budget, authority, need, timing) → discovery call → demo → pilot (time-boxed, with success criteria) → proposal (pricing book) → negotiation (discount rules in 3.4) → contract (Legal templates) → hand-over to CS (template 17.8) → invoice (Finance). Also: partner and reseller deals, tenders, account mapping for school groups. |
| Tools | CRM, proposal and e-signature tool, calendar booking, call notes, pricing book. |
| Docs owned | Sales playbook, qualification guide, demo script, objection handling, proposal template, pilot agreement, hand-over template, win/loss log. |
| First 90 days | Founder closes the first 10 customers personally; writes down what worked; builds the playbook and CRM stages; sets the pilot-to-paid process. |
| When to hire | First sales hire when the founder has closed 10–20 customers with a repeatable process. Add an SDR when reps spend more than 30% of time prospecting. |
| Checklist | Every deal in the CRM with next step and date · No promises outside the roadmap · Every pilot has written success criteria and an end date · Contracts signed before access is given. |

### 5.9 Customer success and account management

| Part | Content |
|---|---|
| Mission | Make customers achieve the outcome they bought, so they renew, grow and refer others. |
| Owner | Founders at first; first CSM at Stage 3; VP Customer later. |
| KPIs | Gross revenue retention (≥ 90%); net revenue retention (≥ 110% for schools); logo churn; time to first value (school live in ≤ 14 days); seat activation (90% in 30 days); health score distribution; renewals on time; referrals and case studies. |
| Rhythm | Weekly at-risk review; monthly health score review; quarterly business reviews (QBRs) with top accounts; renewal planning 90 days ahead. |
| Core processes | Hand-over from Sales → kickoff → onboarding plan (accounts, rostering, training, first win) → adoption campaigns → health score (usage, outcomes, support tickets, sentiment, payment) → QBR with outcomes report → renewal → expansion (more seats, modules, Olympiad) → advocacy (case study, referral). Churn save play and exit interview. |
| Tools | CRM, customer health dashboard, onboarding tracker, email, video calls. |
| Docs owned | Success playbook, onboarding plan template, health score model, QBR template, renewal playbook. |
| First 90 days | Onboard pilot schools personally; define the health score; write the onboarding plan; first QBR with outcomes. |
| When to hire | First CSM at ~20 paying business customers or ₦30m ARR. One CSM per 25–40 schools (or per ₦100m ARR). |
| Checklist | Every account has an owner and health score · No renewal is a surprise · Every churn has an exit interview and a lesson · Outcomes reported, not only usage. |

### 5.10 Customer support

| Part | Content |
|---|---|
| Mission | Solve customers' problems quickly and kindly, and feed what we learn back into the product. |
| Owner | Everyone on a rota at first; support lead at Stage 3. |
| KPIs | First response time (IQSkool: < 2 hours in working hours; < 30 min for school admins during exams); resolution time (< 24 hours for 80%); CSAT (≥ 90%); tickets per 100 active users (falling); self-service rate (help centre deflection); backlog age. |
| Rhythm | Daily queue check; weekly themes report to Product; monthly help-centre update; exam-season and back-to-school surge plans. |
| Core processes | Channels (in-app, email, WhatsApp, phone for schools) → triage by priority (P1 cannot use the product; P2 major feature broken; P3 question; P4 feedback) → resolve or escalate (tier 2: specialist; tier 3: engineering with a bug template) → close with a CSAT survey → tag themes. Refund handling (with Finance), account and data requests (with Legal), safety reports (immediately to T&S). |
| Tools | Help desk (tickets), help centre, macros/saved replies, status page, admin tools with audit log. |
| Docs owned | Support policy, response targets, escalation matrix, macros, help centre articles, known issues list. |
| First 90 days | One shared inbox and ticket system; help centre with the top 30 questions; macros; escalation rules; status page. |
| When to hire | First full-time agent at ~300 tickets a month. One agent per 500–800 tickets a month (depends on complexity). |
| Checklist | Never leave a P1 without an update for more than 1 hour · Safety reports go to T&S at once · Personal data checked before sharing anything · Every repeat question becomes a help article. |

### 5.11 Content and curriculum (domain operations)

Every SaaS has a domain team that makes the product's content or service right: lessons for EdTech, catalogues for marketplaces, templates for productivity tools, rules for fintech. For IQSkool it is the Learning team.

| Part | Content |
|---|---|
| Mission | Create accurate, engaging, curriculum-aligned content that measurably improves learning. |
| Owner | Head of Learning; content producers per module; an academic advisory board from Stage 3. |
| KPIs | Content coverage of each syllabus (ExamPrep: 100% of WAEC/JAMB topics by month 9); content error rate (< 0.5% of items reported); item quality (difficulty and discrimination within range); learner completion; learning gain (pre/post test); time to publish. |
| Rhythm | Weekly production board; weekly error-report review; monthly item analysis; termly curriculum update; yearly syllabus review. |
| Core processes | Syllabus mapping → content plan → writing (style guide) → expert review → accessibility and safety check → publishing → item analysis → fix or retire. Rights and licensing for third-party material. Olympiad question setting with security (sealed question banks, two-person rule). |
| Tools | Content management (admin), review workflow, item bank, analytics. |
| Docs owned | Content guide, style guide, syllabus maps, item bank rules, contributor agreements, Olympiad question security procedure. |
| First 90 days | Syllabus map for the first two modules; style guide; 1,000 reviewed practice questions; review workflow. |
| When to hire | Content producers per module when the backlog exceeds one term; subject experts as paid reviewers. |
| Checklist | Two-person review on every item · Every error report answered in 48 hours · No copyrighted material without a licence · Exam content checked against the current syllabus. |

### 5.12 Trust and safety (and safeguarding)

| Part | Content |
|---|---|
| Mission | Keep users, especially children, safe, and keep the platform free of abuse, fraud and harmful content. |
| Owner | Safeguarding officer (named, trained) from day one; T&S team from Stage 4. |
| KPIs | Safety reports acknowledged in 1 hour and closed in 24 hours (100%); moderation accuracy; repeat offenders; fraud losses; staff safeguarding training (100%). |
| Rhythm | Daily report queue; weekly safety review; monthly trends to leadership; yearly policy review and training. |
| Core processes | Child safety policy; consent and age checks; content moderation (filters + human review); report button everywhere; incident triage (severity 1: risk of harm → act and involve authorities); user sanctions; fraud and payment abuse; staff and tutor vetting; AI output safety review. |
| Tools | Moderation queue (admin), audit log, case management, filters. |
| Docs owned | Child safety and safeguarding policy, community guidelines, moderation procedures, incident log (restricted), vetting procedure. |
| First 90 days | Named safeguarding officer; policy approved by the board; reporting flow live; moderators trained; vetting for every tutor and staff member who can reach children. |
| When to hire | Dedicated T&S staff when reports exceed what the officer can close in 24 hours, or before any feature lets users message each other. |
| Checklist | Safeguarding checklist (safeguarding-and-child-safety.md §10, rules SG-01–SG-14) on every learner-facing release · Serious incidents to CEO and board · Evidence preserved · Lessons fed into product rules. |

### 5.13 Finance

| Part | Content |
|---|---|
| Mission | Keep the company funded, the books right, the money controlled and the decisions informed by numbers. |
| Owner | CEO + outsourced bookkeeper/accountant at first; finance manager at Stage 3; CFO at Stage 5 (or before a large raise). |
| KPIs | Books closed by working day 5; runway; burn vs budget (±10%); cash collection (DSO < 30 days); gross margin; CAC payback; budget accuracy; filings on time (100%); audit with no material findings. |
| Rhythm | Weekly cash position; monthly close and management accounts; monthly budget vs actual; quarterly forecast update; yearly budget, audit and tax returns. |
| Core processes | **Accounting** (chart of accounts, bookkeeping, month-end close, 17.6). **Billing and collections** (prepaid terms with renewal reminders — no auto-renewal or dunning, ADR-020; school invoices per term; Paystack reconciliation; refunds; credit notes; tutor payouts). **Revenue recognition** (subscriptions recognised over the service period; deferred revenue for annual and term plans). **FP&A** (financial model, budget, forecast, scenario planning, unit economics). **Treasury** (bank accounts, FX, cash buffer, four-eyes payments). **Payroll** (with People). **Tax** (VAT, company income tax, PAYE, withholding tax, education tax/levies, transfer pricing if cross-border). **Procurement controls** (purchase approval, vendor onboarding). |
| Tools | Accounting software, payment provider dashboard, expense tool, payroll, spreadsheet model, bank portals. |
| Docs owned | Financial model, budget, pricing book (with CEO), month-end close checklist, finance policies (expenses, purchasing, signatories), tax calendar. |
| First 90 days | Separate business bank account; accounting software with a chart of accounts; billing reconciled monthly; first budget; tax registrations; two-signatory rule. |
| When to hire | Part-time finance manager at ~₦50m annual spend; full-time at Stage 4; CFO before a Series A or B. |
| Checklist | Payment provider and bank reconciled monthly · Deferred revenue correct · No payment without approval and invoice · Runway reported every month · Tax filed before the deadline. |

### 5.14 Legal and compliance (with privacy)

| Part | Content |
|---|---|
| Mission | Protect the company and its users, keep it licensed and compliant, and make deals easy to sign. |
| Owner | Outsourced lawyer + CEO at first; a named Data Protection Officer (DPO) from launch; in-house counsel at Stage 4. |
| KPIs | Contracts turned around in < 5 days; compliance filings on time (100%); data subject requests answered within the legal deadline; zero regulatory penalties; trademark coverage in each market. |
| Rhythm | Monthly contracts register review; quarterly compliance calendar check; yearly policy review and privacy audit. |
| Core processes | Company secretarial (filings, minutes, cap table); commercial contracts (templates: Terms of Service, school agreement, DPA, pilot agreement, partner, sponsor, vendor, NDA); privacy programme (data inventory, lawful bases, consent, DPIAs, retention, rights requests, breach notification within 72 hours, cross-border transfers); IP (trademarks, IP assignment from staff and contractors, open-source licence checks); employment law (with People); consumer protection and advertising rules; competition and prize rules (Olympiad). |
| Tools | Contract management, e-signature, compliance calendar, data inventory. |
| Docs owned | Terms, Privacy Notice, Cookie Notice, Child Safety Policy (with T&S), DPA, SLA, Acceptable Use Policy, Refund Policy, contracts register, compliance register, privacy programme. |
| First 90 days | Customer-facing legal pages; school agreement and DPA templates; data inventory; DPO named; NDPC/regulator registration where required; trademark filings. |
| When to hire | In-house counsel when legal spend outside exceeds the cost of a hire, or at ~50 people. |
| Checklist | No signature without the template or a legal review · Every vendor that touches personal data has a DPA · Breach plan tested yearly · Compliance calendar never misses a date. |

### 5.15 People and HR

| Part | Content |
|---|---|
| Mission | Hire, grow and keep great people, and make the company a fair, safe place to do the best work of their lives. |
| Owner | CEO at first; operations/people generalist at Stage 3; Head of People at Stage 4. |
| KPIs | Time to hire (< 45 days); offer acceptance (≥ 85%); 90-day retention of new hires (≥ 95%); regretted attrition (< 10% a year); engagement score (≥ 75%); reviews done on time (100%); training completion. |
| Rhythm | Weekly hiring review; monthly one-to-ones logged; half-yearly performance reviews; yearly engagement survey, pay review and handbook update. |
| Core processes | Workforce plan (from the budget) → job description and scorecard (17.9) → sourcing → structured interviews → references → offer (bands) → contract (with IP assignment and confidentiality) → onboarding (day 1, week 1, 30-60-90 plan) → one-to-ones → goals → reviews → promotion and pay → learning budget → exit (interview, access removal, final pay). Also: payroll and benefits, leave, remote work, health and safety, conduct and grievance, background checks for anyone who can reach children. |
| Tools | Applicant tracking, HR system, payroll, document signing, learning platform. |
| Docs owned | Handbook, hiring plan, levels and pay bands, job descriptions, onboarding plans, review templates, policies (conduct, leave, remote, harassment, whistleblowing). |
| First 90 days | Employment contracts with IP assignment; handbook v1; hiring process with scorecards; onboarding checklist; payroll set up. |
| When to hire | People generalist at ~15–20 people; recruiter when hiring more than 2 people a month. |
| Checklist | Structured interviews with scorecards · Offers within the band · Onboarding plan before day 1 · Access removed on the last day · Pay equity checked yearly. |

### 5.16 Operations, administration and procurement

| Part | Content |
|---|---|
| Mission | Make the company run smoothly: tools, vendors, offices, travel, events logistics and internal processes. |
| Owner | CEO at first; operations generalist at Stage 3; COO at Stage 4–5. |
| KPIs | SaaS spend per employee; vendor renewals managed before notice dates (100%); internal process cycle times; staff satisfaction with tools. |
| Rhythm | Monthly software and vendor review; quarterly process improvement; yearly vendor renewals planning. |
| Core processes | Procurement (request → compare 3 quotes above the limit → approve per 3.4 → contract → onboard vendor with security/privacy review); vendor and SaaS register; office and equipment; travel and expenses; internal tools and automation; event logistics (Olympiad venues, prizes, judges). |
| Tools | Vendor register, expense tool, ticketing for internal requests. |
| Docs owned | Vendor register, procurement policy, travel and expense policy, asset register (with IT). |
| First 90 days | Vendor and subscription list with owners and renewal dates; expense policy; procurement limits. |
| When to hire | Ops generalist at ~15 people or when founders spend > 5 hours a week on admin. |
| Checklist | No unknown subscriptions · Every vendor has an owner, contract and renewal date · Assets returned at exit. |

### 5.17 Partnerships and business development

| Part | Content |
|---|---|
| Mission | Win distribution, content, technology and funding partners that grow the business faster than we could alone. |
| Owner | CEO at first; partnerships manager at Stage 4. |
| KPIs | Partner-sourced revenue and pipeline; active partners; sponsorship revenue (IQSkool target: financial model, BZ31); partner satisfaction; cost of partner channel. |
| Rhythm | Monthly partner pipeline review; quarterly partner business reviews. |
| Core processes | Partner map (distribution: school associations, telcos, banks; content: publishers, exam bodies; technology: device makers, payment providers; impact: foundations, government) → qualification → pilot → agreement (revenue share, co-marketing, data rules) → enablement → joint planning → review. Sponsorship sales with clear packages and reporting. |
| Tools | CRM (partner pipeline), partner portal or shared folder, contract templates. |
| Docs owned | Partner playbook, partner agreements, sponsorship packages and reports. |
| First 90 days | Partner map; two pilot partners (one distribution, one sponsor); sponsorship deck and packages. |
| When to hire | When partners are a proven channel worth ≥ 20% of new revenue. |
| Checklist | Every partner has a written plan and owner · Sponsors get a report within 30 days after each event · No partner gets children's personal data. |

### 5.18 Revenue operations (RevOps)

| Part | Content |
|---|---|
| Mission | Run one clean revenue engine across Marketing, Sales and Customer Success: data, process, tools and forecasting. |
| Owner | Sales lead at first; RevOps analyst at Stage 4. |
| KPIs | CRM data quality; forecast accuracy; funnel conversion by stage; quote-to-cash time; tool adoption. |
| Rhythm | Weekly forecast; monthly funnel report; quarterly territory, quota and compensation plans. |
| Core processes | Lifecycle stages and definitions (lead, MQL, SQL, opportunity, customer, at-risk, churned); CRM administration; routing; quoting and approvals; commission plans; quote-to-cash with Finance; pipeline and retention reporting. |
| Tools | CRM, BI, quoting, commission calculator. |
| Docs owned | Funnel definitions, CRM guide, commission plans, forecast method. |
| First 90 days | Lifecycle definitions agreed by Marketing, Sales and CS; one funnel dashboard. |
| When to hire | At 5+ revenue staff or when the forecast is regularly wrong by more than 20%. |
| Checklist | One definition per stage · Commission paid only on collected revenue · Forecast vs actual reviewed monthly. |

### 5.19 Community and events

| Part | Content |
|---|---|
| Mission | Build a community that teaches, competes, helps each other and brings new members in. |
| Owner | Head of Learning at first; community manager at Stage 3; events team at Stage 4. |
| KPIs | Active community members; member-to-member answers; event registrations and attendance; Olympiad entrants (10,000 in season 1); sponsor renewal; community-sourced sign-ups. |
| Rhythm | Daily moderation; weekly community programme; seasonal event calendar; post-event reports within 14 days. |
| Core processes | Community guidelines (with T&S) → onboarding of members → programmes (challenges, live classes, teacher circles) → recognition (badges, leaderboards, certificates) → events (plan, budget, venues, judges, rules, safety, results, certificates, sponsor report). |
| Tools | Community platform or in-product spaces, event management, certificates (verifiable). |
| Docs owned | Community guidelines, event playbook, competition rules, prize terms, post-event report template. |
| First 90 days | Teacher and parent communities live; first online challenge; Olympiad season plan and rules approved by Legal. |
| When to hire | Community manager when daily moderation and programming exceed 2 hours a day. |
| Checklist | Rules published before registration opens · Results verifiable · Prizes delivered within 30 days · Children's events supervised and safeguarded. |

### 5.20 Investor relations and fundraising

| Part | Content |
|---|---|
| Mission | Keep investors informed and supportive, and raise the right money at the right time on fair terms. |
| Owner | CEO (with Finance). |
| KPIs | Runway; months between raises; investor update sent monthly; round closed within target time; dilution within plan. |
| Rhythm | Monthly investor update; quarterly board; fundraising sprint of 8–12 weeks when needed, started with 9+ months of runway left. |
| Core processes | Milestone plan for the next round → investor pipeline in a CRM → narrative and deck → financial model → data room (17.12) → meetings → term sheet (lawyer reviews) → due diligence → close → announce. |
| Tools | Investor CRM, data room, cap table tool, e-signature. |
| Docs owned | Investor updates, pitch deck, data room index, cap table summary, round history. |
| First 90 days | Monthly update habit; investor pipeline started 6 months before the raise; data room skeleton. |
| When to hire | Not a hire; the CEO owns it. A CFO helps from Series A. |
| Checklist | Never let runway fall below 6 months without a funded plan · Data room always current · Every investor commitment in writing. |

## Part 6. The SaaS metrics handbook

One definition per metric, used by every department, the board and investors. The data team owns this list; changes need a decision record.

### 6.1 Revenue metrics

| Metric | Definition and formula | Good benchmark | IQSkool target (month 12) |
|---|---|---|---|
| MRR | Monthly recurring revenue: active prepaid terms normalised to a month (term amount ÷ months in the term; school licences ÷ 12). Excludes one-off fees (Resource Hub, Olympiad entries) | — | business-plan.md §3 (base ₦14.0m) |
| ARR | MRR × 12 (run rate) | — | business-plan.md §3 (base ₦168m) |
| New MRR | MRR from new customers this month | — | — |
| Expansion MRR | Extra MRR from existing customers (more seats, upgrades, add-ons) | ≥ 20% of new MRR at Stage 4 | — |
| Contraction MRR | MRR lost from downgrades | — | — |
| Churned MRR | MRR lost when a term ends without a new term (prepaid model: no cancellations mid-term) | — | — |
| Term renewal rate | Terms renewed within 14 days of their end date ÷ terms that ended | ≥ 70% families, ≥ 90% schools | — |
| Net new MRR | New + expansion − contraction − churned | Positive every month | — |
| ARPA | Average revenue per account: MRR ÷ paying accounts | Rising | By segment, from the financial model (BZ31) |
| Non-recurring revenue | Olympiad fees, sponsorships, Resource Hub one-offs, services (reported separately) | < 30% of revenue | Financial model (BZ31) |
| Bookings | Value of contracts signed in the period (may be multi-year) | — | — |
| Billings | Amount invoiced in the period | — | — |
| Deferred revenue | Billed but not yet earned (annual and term prepayments) | — | — |

### 6.2 Retention metrics

| Metric | Definition and formula | Good benchmark | IQSkool target |
|---|---|---|---|
| Logo churn | Customers lost in period ÷ customers at start | SMB < 3%/month; schools < 10%/year | Schools < 10%/yr; families < 5%/month |
| Gross revenue retention (GRR) | (Start MRR − contraction − churn) ÷ start MRR, over 12 months | ≥ 90% (B2B) | ≥ 90% |
| Net revenue retention (NRR) | (Start MRR + expansion − contraction − churn) ÷ start MRR, over 12 months | ≥ 100%; great ≥ 120% | ≥ 110% (schools) |
| Cohort retention | % of a sign-up month's customers still active after N months | Curve flattens | Family M6 ≥ 45% |
| Seat utilisation | Active seats ÷ paid seats | ≥ 80% | ≥ 85% |

### 6.3 Acquisition and efficiency metrics

| Metric | Definition and formula | Good benchmark | IQSkool target |
|---|---|---|---|
| CAC | (Sales + marketing cost in period, incl. salaries) ÷ new customers in period. Report blended and paid-only | — | School ≤ ₦600k; family ≤ ₦6k |
| CAC payback (months) | CAC ÷ (ARPA × gross margin %) | < 12 months (SMB < 6) | ≤ 6 |
| LTV | ARPA × gross margin % ÷ monthly churn rate (cap at 5 years) | — | — |
| LTV:CAC | LTV ÷ CAC | ≥ 3 | ≥ 3 |
| Magic number | (Net new ARR this quarter) ÷ (S&M spend last quarter) | ≥ 0.75 | ≥ 0.8 |
| Burn multiple | Net burn ÷ net new ARR | < 2 (great < 1) | < 2 by month 18 |
| Rule of 40 | Revenue growth % + profit (EBITDA or free cash flow) margin % | ≥ 40 (Stage 4+) | — |
| Gross margin | (Revenue − cost of revenue) ÷ revenue. Cost of revenue: hosting, AI, payment fees, support, content delivery, CS | 75–85% | ≥ 75% |
| Revenue per employee | ARR ÷ full-time staff | Rising | — |
| Funnel conversion | Visit → sign-up → activated → paid; lead → demo → pilot → won | Track each step | Demo → paid 30% |

### 6.4 Product and customer metrics

| Metric | Definition | IQSkool target |
|---|---|---|
| North Star | Weekly active learners with 3+ completed activities | 40,000 by month 12 |
| Activation rate | % of new accounts reaching the activation event in 7 days | 60% |
| DAU/MAU | Daily active ÷ monthly active users (stickiness) | ≥ 25% |
| Time to first value | Time from sign-up (or contract) to the first outcome | Family 1 day; school 14 days |
| Feature adoption | % of active accounts using a feature 30 days after release | ≥ 30% for core features |
| NPS | % promoters (9–10) − % detractors (0–6) | ≥ 40 |
| CSAT | % of satisfied ratings on support and key flows | ≥ 90% |
| Customer effort score | How easy it was to get help or do a task | Improving |
| Health score | Weighted score from usage, outcomes, support, sentiment and payment (template 17.15) | 80% of schools green |

### 6.5 Operational metrics

| Metric | Definition | Target |
|---|---|---|
| Uptime | % of time the product is available (monthly) | 99.9% |
| P1 incidents | Incidents that stop most users from using the product | ≤ 1 per quarter |
| Mean time to restore | Average time from incident start to recovery | < 1 hour |
| First response time | Time to first human reply on a ticket | < 2 hours |
| DSO | Days sales outstanding: receivables ÷ revenue × days | < 30 days |
| Close time | Working days to close the month | ≤ 5 |
| Time to hire | Days from approved role to accepted offer | < 45 |

### 6.6 Rules for reporting metrics

- Report **trends** (last 6–12 months), not single numbers. Show plan vs actual.
- Separate **recurring** from **non-recurring** revenue in every report.
- Show **cohorts** for retention; averages hide churn.
- State the **currency** and FX rate used. Keep local currency as the base; show USD for investors.
- A metric that changes definition starts a new series; never silently rewrite history.

## Part 7. Pricing and packaging playbook

### 7.1 Principles

1. **Charge for the value metric** customers understand and that grows with value (IQSkool: children for families, students for schools, entrants for Olympiad).
2. **Three plans** at most per segment, plus Free and a custom plan for large customers.
3. **Free has a purpose**: it proves value fast and feeds paid plans; it must not satisfy the paying customer completely.
4. **Prepay per term** (3, 6 or 12 months) with a discount for longer terms (IQSkool: −10% and −20%) to improve cash and retention; remind before each end date instead of charging automatically.
5. **Local prices** in local currency; regional pricing for other markets (purchasing power, not FX conversion).
6. **Discounts have rules** (3.4) and expiry dates; never discount the list price on the website.
7. **Grandfather** existing customers for at least one renewal cycle when prices rise; give 60 days' notice.
8. **Test prices** with new customers only, one variable at a time, for at least one full buying cycle.

### 7.2 Packaging template

| | Free | Plan 1 | Plan 2 | Plan 3 / Custom |
|---|---|---|---|---|
| Who it is for | `{{who}}` | `{{who}}` | `{{who}}` | `{{who}}` |
| Value metric and limit | | | | |
| Core features | | | | |
| Premium features | — | | | |
| Support | Help centre | Email | Priority | Named CSM, SLA |
| Price (monthly / yearly) | ₦0 | | | Quote |

### 7.3 IQSkool packaging (as built)

Prices are in [billing.md §1](./billing.md) (source: the price book seed, ADR-017); this table shows **what each package gives**, not the amounts.

| Segment | Free | Paid | Business |
|---|---|---|---|
| Learners | First topic of every StudyMate subject (lesson and practice); Module 1 of every TechKids course; limited ExamPrep and MindGames; daily Olympiad challenge (ADR-019) | **Pro**: every StudyMate topic, TechKids Pro courses, full ExamPrep and MindGames. **Elite**: + Elite courses, tutor StudyMate subjects, Olympiad qualifiers. **Genius**: + Genius courses, finals, tutoring discount | — |
| Families | Free per child | **Family** (2 children) and **Family Plus** (3–5 children) at Pro level per child; Family Plus adds tutor subjects | — |
| Teachers | Account, appraisal, certificates | **Teacher Pro** (EdNet tools); **EdNet courses** booked one at a time per term, with signed certificates | — |
| Schools and clubs | Classes with join codes and class sign-in; pilot terms in the sales playbook | **School** licence per learner per year, billed per term | Group terms by quote |
| Tutors | Listing after appraisal ranking and the required courses | Live tutoring for 3 or 6 months (platform fee 15–25% by tier); StudyMate subjects that earn royalties (50/40/30% share by tier) | — |
| Resource Hub | Catalogue | IQSkool eBooks and software bought per term for a child or an adult; affiliate links only for adults (SG-09) | — |
| Competitions | Practice rounds | Olympiad entries (fees: decision pending, remaining-work.md #13) | Sponsorship packages |

Every purchase is prepaid for 3, 6 or 12 months (tutoring 3 or 6), with −10% for 6 months and −20% for 12; buying again extends the end date; nothing renews automatically (ADR-020). Open price decisions: D-02 (non-NGN), D-16 (courses), D-17 (tutoring fee and royalties), D-18 (payout method).

### 7.4 Pricing review checklist (quarterly)

Win/loss reasons mention price? · Discount rate rising? · ARPA by segment vs target · Plan mix (too many on the cheapest plan?) · Competitor prices · Cost to serve per plan (AI, hosting, support) · Gross margin by plan · Customer feedback on value.

## Part 8. Go-to-market playbook

### 8.1 Choose the sales motion

| Motion | When it fits | Typical deal size | IQSkool use |
|---|---|---|---|
| Self-serve (product-led) | Individual buyers, simple product, low price | < ₦50k/yr | Families, teachers |
| Inside sales | Small business buyers, demo needed | ₦50k–₦5m/yr | Small and mid schools |
| Field sales | Large or relationship-driven buyers | > ₦5m/yr | School groups, state programmes |
| Partner and channel | Partners already own the customer relationship | Varies | School associations, telcos, banks |
| Community-led | Users gather around a shared interest | — | Olympiad, teacher circles |

### 8.2 The first 100 customers

| Step | What | Done when |
|---|---|---|
| 1. Design partners | 5–10 customers who help shape the product for free or at cost, with written expectations | Weekly feedback; 3 of them would be "very disappointed" without the product |
| 2. Founder-led sales | Founders sell to the next 10–20, write down every objection and answer | Repeatable pitch and demo; win rate ≥ 25% |
| 3. Paid pilots | Time-boxed pilots (4–8 weeks) with success criteria and a price after | ≥ 60% of pilots convert |
| 4. Case studies | Results from the first customers, in their words, with numbers | 3 case studies, one per segment |
| 5. First channel | Pick the channel with the best CAC and scale it | CAC payback within target for 3 months |
| 6. First hires | Sales and CS hires take over the written playbook | New rep closes first deal in 60 days |

### 8.3 Launch plan template

| Item | Content |
|---|---|
| What and who | Feature or product; target segment; problem solved |
| Launch tier | Tier 1 (major: press, events, all channels), Tier 2 (email, blog, in-app), Tier 3 (release notes) |
| Goals | Adoption, sign-ups, revenue, by date |
| Readiness | Product (switch on, tested), Support (macros, help articles), Sales (pitch, demo, pricing), CS (customer emails), Legal (terms), Finance (billing set up) |
| Channels and assets | Website, email, in-app, social, PR, partners, events |
| Timeline | T−30 brief; T−14 assets; T−7 internal training; T0 launch; T+7 first results; T+30 review |
| Owner | Product marketing (or Product) |

### 8.4 IQSkool launch waves

Waves follow the build plan in [a0_dev.md §2](./a0_dev.md); a wave starts only when its modules are **Live** in [functionality-summary.md](./functionality-summary.md).

| Wave | When | What is sold | Segments | Main channel |
|---|---|---|---|---|
| Closed beta (pilot) | December 2026, before GA | StudyMate and TechKids for the subjects and courses that are live; parent reports; class sign-in; EdNet courses | 5 pilot schools and their families (≥ 500 learners) | Founder-led, school owner events |
| GA Nigeria | 1 January 2027 | Full NGN price book; Family plans; tutor marketplace | Families, paying schools, tutors | Referrals, WhatsApp communities, exam-season campaigns |
| Phase 2 | Apr–Jul 2027 | ExamPrep mocks, MindGames (chess, Q-Maths), AI study helper, EdNet v1, school seats | National; schools at scale | Field sales, school associations |
| Phase 3 | Jul–Nov 2027 | Olympiad season 1, Q-Code, word game, Q-Lang, EdNet v2 | National; sponsors | Sponsors, media, partners |

## Part 9. Finance: model, budget, unit economics and controls

### 9.1 The financial model (BZ31)

| Sheet | Content |
|---|---|
| Assumptions | Prices, conversion rates, churn, CAC by channel, salaries, hosting and AI cost per user, payment fees, FX, tax rates |
| Revenue build | Bottom-up by segment and plan: new, expansion, churn, ARR; non-recurring lines separately |
| Cost of revenue | Hosting, AI, payment fees, support and CS share, content delivery |
| Operating costs | Headcount plan by department (start month, salary, taxes, benefits); tools; marketing; rent; legal; travel |
| P&L | Monthly for 24 months, then yearly to 5 years |
| Cash flow | Collections timing (termly prepay), payment terms, capex, tax, funding |
| Balance sheet | Cash, receivables, deferred revenue, payables |
| Unit economics | CAC, payback, LTV, gross margin per segment |
| Scenarios | Base, downside (−30% revenue, +2 months sales cycle), upside |
| Dashboard | ARR, burn, runway, headcount, key ratios |

### 9.2 Budget and spending rules

- The annual budget sets spending **by department and month**; leaders own their line and report variance monthly.
- Spending inside budget follows the approval limits (3.4); spending outside needs a budget request (one page: why, cost, return, alternative).
- **Hiring is the biggest cost.** No hire without an approved position in the plan.
- **Keep a cash buffer** of at least 3 months of burn that is not in the plan.
- **Default alive check** each month: at current growth and burn, does the company reach profitability before cash runs out? If not, the CEO presents a plan at the next MBR.

### 9.3 Financial controls

| Control | Rule |
|---|---|
| Four-eyes payments | Every bank payment needs two people: one prepares, one approves |
| Segregation of duties | The person who approves a vendor does not pay it; the person who bills does not reconcile |
| Reconciliations | Bank, payment provider, payroll and receivables reconciled monthly |
| Revenue recognition | Subscription revenue recognised evenly over the service period; set-up fees over the expected life; Olympiad fees when the event is delivered |
| Refunds and credits | Need a reason, approval (3.4) and a record linked to the customer |
| Expenses | Receipts within 7 days; card limits; monthly review by the budget owner |
| Fixed assets | Register with owner and location; disposal approved |
| Access | Finance systems on least privilege with 2FA; reviewed quarterly |
| Audit trail | Every money action in the product is logged (ledger, admin audit log) |

### 9.4 Tax and statutory calendar (Nigeria example; replace per country)

| Item | Frequency | Due | Owner |
|---|---|---|---|
| VAT return (7.5%) | Monthly | 21st of the following month | Finance |
| PAYE (staff income tax) | Monthly | 10th of the following month (state tax authority) | Finance / People |
| Withholding tax on vendor payments | Monthly | 21st of the following month | Finance |
| Pension contributions | Monthly | Within 7 days of salary | People |
| Company income tax and education tax | Yearly | Within 6 months of year-end | Finance + tax adviser |
| Audited financial statements | Yearly | With the tax return | Finance + auditor |
| CAC annual return | Yearly | Per CAC schedule | Legal |
| Data protection compliance audit return (NDPC) | Yearly | Per NDPC schedule | DPO |

## Part 10. Legal and compliance register

### 10.1 Legal documents every SaaS needs

| Document | Audience | Owner | Must include |
|---|---|---|---|
| Terms of Service | All users | Legal | Accounts, acceptable use, payments, cancellation, IP, liability limits, governing law, changes |
| Privacy Notice | All users | DPO | What data, why (lawful bases), who it is shared with, retention, rights, transfers, contact, children |
| Cookie Notice and consent | Website visitors | DPO | Categories, consent, how to change choices |
| Child Safety and Safeguarding Policy | Users, staff, schools | Safeguarding officer | Consent, contact rules, reporting, escalation, staff vetting |
| Acceptable Use Policy / Community guidelines | Users | T&S | What is not allowed, enforcement steps |
| Refund and Cancellation Policy | Paying users | Finance / Legal | When refunds apply, how to cancel, timelines |
| Customer (school) agreement | Business customers | Legal | Order form, term, fees, SLA, data processing, termination |
| Data Processing Agreement (DPA) | Business customers and vendors | DPO | Roles (controller/processor), security, sub-processors, breach notice, deletion |
| Service Level Agreement (SLA) | Business customers | Engineering / Legal | Uptime, support times, credits |
| Pilot agreement | Pilot customers | Sales / Legal | Scope, length, success criteria, price after, data terms |
| Partner, reseller and sponsor agreements | Partners | Partnerships / Legal | Roles, revenue share, brand use, data rules, term |
| Contributor and tutor agreements | Content creators, tutors | Content / Legal | IP licence or assignment, quality, conduct, vetting, payment |
| Competition rules and prize terms | Olympiad entrants | Community / Legal | Eligibility, consent, rules, judging, prizes, appeals, publicity |
| Employment contracts and IP assignment | Staff | People / Legal | Role, pay, confidentiality, IP assignment, notice |
| Contractor agreements | Contractors | People / Legal | Scope, IP assignment, confidentiality, data rules |
| NDA (mutual) | Partners, candidates | Legal | Short, mutual, 2–3 years |

### 10.2 Privacy programme (any SaaS that holds personal data)

| Step | What |
|---|---|
| Data inventory | Every personal data field: where it is, why, lawful basis, retention, who can see it, which vendors process it |
| Lawful bases and consent | Contract, consent, legitimate interest, legal obligation; parental consent for children |
| DPIA | Data protection impact assessment before high-risk processing (children, AI, profiling, new vendor with sensitive data) |
| Rights requests | Access, correction, deletion, portability, objection: process and deadline (NDPA and GDPR: generally within one month) |
| Retention and deletion | Rules per data type; automated deletion where possible |
| Security | Encryption, access control, logging, backups, vendor reviews |
| Breach response | Assess, contain, notify the regulator within 72 hours where required, notify affected users, record |
| Cross-border transfers | Adequacy or contractual safeguards for data stored or processed abroad |
| Training | Every staff member yearly; role-specific for Support, Eng and T&S |
| Registration and audits | Regulator registration and yearly audit filings where required |

### 10.3 Compliance calendar template

| Month | Item | Owner | Evidence |
|---|---|---|---|
| Every month | Contracts register and renewals; tax filings; reconciliations | Legal, Finance | Register; filings |
| Every quarter | Access review; policy check; board meeting; privacy requests review | Security, Legal, CEO | Review log; minutes |
| Yearly | Annual return; audit; data protection audit; pen test; BCP test; policy re-approval; staff training; insurance renewal; trademark watch | Legal, Finance, DPO, Security, COO | Filings; reports; training records |

## Part 11. Risk management, incidents and business continuity

### 11.1 Risk register (template and IQSkool top risks)

Score = likelihood (1–5) × impact (1–5). Review monthly; anything ≥ 15 goes to the board.

| Risk | L | I | Score | Owner | Controls | Trigger to act |
|---|---|---|---|---|---|---|
| Cash runs out before next raise | 3 | 5 | 15 | CEO | Monthly runway; raise at 9 months left; downside plan | Runway < 9 months |
| Child safety incident | 2 | 5 | 10 | Safeguarding officer | Policy, moderation, vetting, no private messaging | Any severity 1 report |
| Slow school sales cycles | 4 | 4 | 16 | Sales lead | Sell in term breaks; pilots; termly billing | Pipeline coverage < 2× |
| Data breach | 2 | 5 | 10 | CTO | 2FA, least privilege, encryption, pen test | Any suspected breach |
| Key person leaves | 3 | 4 | 12 | CEO | Documented processes; two people per critical task; vesting | Resignation of a leader |
| Content errors in exam prep | 3 | 3 | 9 | Head of Learning | Two-person review; error reports in 48 hours | Error rate > 0.5% |
| Outage during exam season | 2 | 4 | 8 | CTO | Load tests; freeze before exams; on-call | Traffic > 70% of tested capacity |
| FX and inflation erode margins | 4 | 3 | 12 | Finance | Local hosting where possible; price reviews; USD reserves | Hosting cost +20% |
| AI cost or model change (self-hosted) | 3 | 3 | 9 | CTO | Usage limits, caching, small-model routing, GPU capacity planning, eval gate before any model change, cost alerts | AI cost > 8% of revenue |
| Regulatory change | 2 | 3 | 6 | Legal | Watch regulators; trade associations | New rule published |

### 11.2 Incident severity (company-wide, not only technical)

| Severity | Examples | First response | Who leads | Who is told |
|---|---|---|---|---|
| SEV1 | Child at risk; data breach; full outage; payments wrong for many users | Immediately, 24/7 | CEO + domain owner | Board, regulator if required, affected users |
| SEV2 | Major feature down; serious complaint going public; key customer threatens to leave | Within 1 hour | Department head | Leadership |
| SEV3 | Minor feature issue; single customer complaint | Same working day | Team lead | Team |

### 11.3 Crisis communication steps

1. **Stabilise** (stop the harm). 2. **Assemble** the incident team in the incident channel. 3. **Assess** facts: what, who, since when, how many. 4. **Decide** who must be told and by when (users, schools, parents, regulator, board, partners). 5. **Communicate** early, honestly, in plain words: what happened, what we did, what users should do, when the next update comes. 6. **Update** on schedule until closed. 7. **Review** in a blameless postmortem within 5 working days (template 17.11) and publish what changes.

### 11.4 Business continuity plan (BCP)

| Scenario | Plan | Recovery target |
|---|---|---|
| Hosting or data centre failure | Restore from off-site backups to the standby provider (runbook in DevOps guide) | Back online in 4 hours; data loss ≤ 1 hour |
| Payment provider down | Second provider or bank transfer with manual reconciliation | Payments resume in 1 day |
| Key person unavailable | Named deputy per critical role; documented runbooks; shared credentials in the password manager (with break-glass) | No critical task blocked > 1 day |
| Office or power loss | Remote work; laptops and mobile data allowance | Same day |
| Cyber attack (ransomware, account takeover) | Isolate, rotate secrets, restore from clean backups, notify | Per incident plan |
| Loss of a major customer or partner | Concentration limit: no customer > 15% of revenue; diversified channels | Plan within 1 week |
| Funding round fails | Downside budget ready: cuts that extend runway by 6+ months | Decision within 2 weeks |

## Part 12. Policies library

Each policy is one to three pages, has an owner, is approved by the CEO (or the board where marked) and is reviewed yearly. Staff confirm they have read the core policies at onboarding and once a year.

| Policy | Owner | Approved by | Who must read it |
|---|---|---|---|
| Code of conduct and values | CEO | Board | Everyone |
| Child safety and safeguarding | Safeguarding officer | Board | Everyone |
| Information security | CTO | CEO | Everyone |
| Acceptable use of company systems | CTO | CEO | Everyone |
| Access control (joiner, mover, leaver) | CTO / People | CEO | Managers, IT |
| Data protection and privacy (internal) | DPO | Board | Everyone |
| Data retention and deletion | DPO | CEO | Eng, Support, Finance |
| Incident response and breach notification | CTO / DPO | CEO | Leaders, Eng, Support |
| Business continuity | COO | Board | Leaders |
| Anti-bribery and corruption | Legal | Board | Everyone, especially Sales and Partnerships |
| Conflicts of interest and gifts | Legal | Board | Everyone |
| Whistleblowing | Legal | Board | Everyone |
| Anti-harassment and equal opportunity | People | CEO | Everyone |
| Leave, working hours and remote work | People | CEO | Everyone |
| Expenses and travel | Finance | CEO | Everyone |
| Procurement and vendor management | Ops / Finance | CEO | Budget holders |
| Delegation of authority (approval limits, 3.4) | CEO | Board | Leaders |
| Pricing and discounts | CEO / Finance | CEO | Sales, CS, Support |
| Refunds | Finance | CEO | Support, CS, Finance |
| Content standards and copyright | Head of Learning | CEO | Content, Marketing |
| Responsible AI | CTO / DPO | CEO | Eng, Product, Content, Support |
| Social media and public statements | Marketing | CEO | Everyone |
| Open-source use | CTO | CTO | Eng |

## Part 13. Tools stack by department

Choose one tool per job, give it an owner, connect it to single sign-on when possible, and review the list monthly (5.16). Start with free or low-cost tiers; upgrade only when the team feels the limit.

| Department | Job | Starter choice (examples) | When to upgrade |
|---|---|---|---|
| Everyone | Email, calendar, docs, drive | Google Workspace or Microsoft 365 | — |
| Everyone | Chat and video | Slack or Teams; Google Meet or Zoom | — |
| Everyone | Password manager and 2FA | Bitwarden or 1Password | — |
| Everyone | Project and task tracking | Linear, Jira, Trello or GitHub Projects | When teams need cross-team roadmaps |
| Product / Eng | Code, CI/CD, issues | GitHub with Actions (`.github/workflows/ci.yml`) | — |
| Product / Eng | Error tracking, uptime, logs | Sentry, an uptime monitor, server logs | Centralised logging at Stage 4 |
| Product | Product analytics and feature switches | Built-in event table + BI; admin feature switches | Dedicated analytics at Stage 4 |
| Design | Design and prototypes | Figma | — |
| Data | BI and dashboards | Metabase or Looker Studio on a read replica | Warehouse at Stage 4 |
| Marketing | Website, email, social, ads | Product site, email platform (Brevo, Mailchimp), WhatsApp Business, ad managers | Marketing automation at Stage 4 |
| Sales / CS / RevOps | CRM | HubSpot (free) or Pipedrive | When forecasting and routing become complex |
| Sales | Proposals and e-signature | Docs templates + an e-signature tool | — |
| Support | Help desk and help centre | Built-in help centre (`/help`) and support desk (`/support`, step 0.10), or Freshdesk / Zendesk | When volume > 1,000 tickets a month |
| Finance | Accounting, expenses, payroll | Cloud accounting (QuickBooks, Xero, Zoho Books), expense cards, payroll provider | ERP at Stage 5 |
| Finance | Payments | Paystack (built: checkout, verify, webhooks; Transfers for tutor payouts next), Flutterwave (mobile money, step 2.5), Stripe (diaspora, step 3.5) | Second provider for continuity |
| Product / Eng | Messaging | SMTP provider for email; Termii for SMS codes; WhatsApp Business (step 1.4) | Dedicated CPaaS at scale |
| Legal | Contracts and signatures | Templates folder + contracts register + e-signature | Contract management at Stage 4 |
| People | Hiring and HR records | Simple applicant tracker, HR system | HRIS at ~25 people |
| Security / IT | Device management, SSO | Workspace device management, SSO | MDM and SIEM at Stage 4 |
| Board / IR | Cap table, data room, investor CRM | Cap table tool, shared folder with access control, CRM pipeline | Virtual data room for large rounds |

## Part 14. Stage playbooks: from idea to scale

| Stage | Goal | Must do | Must not do | Gate to the next stage |
|---|---|---|---|---|
| **0. Idea** | Find a real problem | 50+ customer interviews per segment; write the business brief; small paid tests (landing page, pre-sales) | Build a big product; hire; raise large money | 10+ people would pay or pre-pay; problem is frequent and expensive |
| **1. Validation** | Prove someone pays for the solution | Prototype or concierge service; 5–10 design partners; founders' agreement; entity and bank | Scale marketing; complex pricing | Design partners use it weekly; first payments |
| **2. MVP and pilots** | Prove value and retention | a0_saas_dev.md Stages 1–7; paid pilots with success criteria; activation metric; support and safety basics; legal pages | Build every module at once; enterprise features | 40%+ of users "very disappointed" without it; pilot-to-paid ≥ 60%; cohort retention flattens |
| **3. Product-market fit** | Find one repeatable growth channel | Founder-led sales → playbook; first sales, CS and support hires; pricing tests; MBR and OKRs; finance basics | Expand to new markets or segments | One channel with CAC payback within target for 3 months; NRR ≥ 100% |
| **4. Scale** | Grow fast and efficiently | Department heads; layered management; data team; security programme; second and third channels; partnerships | Lose unit economics; hire ahead of revenue without a plan | Rule of 40 path; burn multiple < 2; leaders in every department |
| **5. Expansion** | New markets, segments and products | Country playbook (legal entity, payments, pricing, partners, local team); new product lines from the same customers | Copy-paste the home market without research | Each new market hits its own stage gates |
| **6. Maturity / exit options** | Profitable, durable company | Governance, audit, compliance at scale; M&A readiness; IPO or strategic options | Neglect the core product | Board decision |

### 14.1 Country expansion checklist (Stage 5)

Market research and ICP · legal entity or employer-of-record · tax registration · data protection rules and data location · local payment methods and currency · local pricing · local curriculum or product changes · language · partners and channels · first local hire (country lead) · launch plan with stage gates · support hours and channels · risk register update.

## Part 15. Cross-department workflows (end to end)

The handoffs between departments are where companies fail. Each workflow has one owner who watches it end to end.

| Workflow | Steps (department) | Owner | Measure |
|---|---|---|---|
| **Lead to cash** | Campaign (Marketing) → lead and qualification (Sales) → demo and pilot (Sales, CS) → proposal and contract (Sales, Legal) → order and invoice (Finance) → payment and reconciliation (Finance) → hand-over (Sales → CS) | RevOps / Sales lead | Lead-to-cash days; DSO |
| **Onboard to renew** | Kickoff (CS) → set-up and training (CS, Support) → first value (CS, Product) → adoption (CS, Marketing lifecycle) → QBR (CS) → renewal and invoice (CS, Finance) → expansion (CS, Sales) | CS lead | Time to first value; NRR |
| **Idea to launch** | Insight (Support, Sales, CS, Data) → problem brief and priority (Product) → design (Design) → build and test (Eng) → content (Content) → safety check (T&S) → release with switch (Eng, Product) → launch (Marketing, Sales, CS, Support) → measure (Data) | Head of Product | Lead time; adoption at 30 days |
| **Issue to resolution** | Ticket (Support) → triage → fix or bug (Eng) → release → customer told (Support) → help article (Support) → theme report (Product) | Support lead | Resolution time; repeat tickets |
| **Safety report to closure** | Report (anyone) → triage (T&S) → action (T&S, Support, Eng) → notify (Legal, CEO if SEV1) → record and lesson (T&S, Product) | Safeguarding officer | Time to close; repeat reports |
| **Hire to retire** | Position approved (CEO, Finance) → job and scorecard (People, manager) → interviews → offer → contract → onboarding (People, IT) → reviews → exit (People, IT, Finance) | Head of People | Time to hire; 90-day retention |
| **Procure to pay** | Request (any) → quotes and approval (Ops, budget owner) → security and privacy review (IT, DPO) → contract (Legal) → purchase order → invoice → payment (Finance, four-eyes) | Operations | Vendors with owners; on-time payment |
| **Record to report** | Transactions (all) → bookkeeping (Finance) → reconciliations → close (5 days) → management accounts → MBR → board pack → statutory accounts | Finance | Close days; audit findings |
| **Plan to review** | Strategy (CEO) → annual plan and budget (Leadership, Finance) → OKRs (departments) → weekly scorecard → MBR → quarterly review → board | CEO / COO | OKR score; plan vs actual |

### 15.1 How each process runs in the product today

The owner runs the process; the product does the steps marked as built. "Measure" names where the number comes from.

| Process | Steps in the product | Built? | Owner | Measure (source) |
|---|---|---|---|---|
| Family sign-up | `/register` → email verification → add children (`/children/add`, consent recorded) → trust a device → child signs in with PIN or pictures | ✅ | Growth | Sign-ups, verified %, children added (`acc_users`, `prf_learner_profiles`) |
| Teen sign-up | Self-register 13–17 naming a guardian → guardian approves by email (`/parent-consent`) | ✅ | Growth | Approval rate |
| School onboarding | School admin account → staff verification (step 0.10) → teacher creates classes and join codes (`/teach/classes`) → adds learners (school-agent consent) → learners use `/class-login` | ◐ (verification console next) | Sales → CS | Classes, learners per class, weekly active per class |
| Selling a plan | `/pricing` → `/checkout` (price from the price book) → Paystack → verified payment → entitlement for the term → receipt email | ✅ | RevOps | Paid invoices, conversion, term mix (`bil_invoices`, `bil_entitlements`) |
| Renewal | Reminders before the end date → buy again to extend; access returns to Free at the end date | ◐ (reminder job next) | CS / RevOps | Term renewal rate |
| Refund | Request → approval within limits → provider refund → reversing ledger entries | ☐ (step 0.9) | Finance | Refunds by reason |
| Course booking (educators, parents) | `/courses` → book for a term → lessons and checks → signed certificate → public verification | ✅ | Educator programmes | Bookings, completions, certificates (`en_cpd_*`, `en_credentials`) |
| Tutor onboarding | Appraisal by a school or the tutor network → required courses → top 3/10/20% tier → listing (`/tutor/listing`) | ✅ | Tutor network | Eligible tutors by tier |
| Live tutoring | Parent finds a tutor (`/parent/tutors`) → books 3 or 6 months → pays → tutor schedules sessions → notes and homework → parent rates | ✅ (video and Paystack Transfers payouts next) | Tutor network | Bookings, sessions completed, average rating (`en_bookings`, `en_tutor_sessions`) |
| Tutor royalties | Tutor submits a StudyMate subject → author review → published → monthly royalty run (`scripts/royalties-run.php`) → payouts | ✅ (payout transfers next) | Finance | Royalty lines per month (`en_royalty_lines`) |
| Content production | Write content files → subject-expert review → validation tests → publish → `composer summary` | ◐ (authoring studio: step 1.1) | Head of Learning | Live share in functionality-summary.md |
| Progress reporting | Learning events → study, MindGames and Olympiad reports → parent shares an expiring link | ✅ (weekly WhatsApp report: step 1.5) | CS | Reports viewed, links shared |
| Support | Help centre → support desk (step 0.10) | ◐ | Support | First response time |
| Safeguarding | Report button → queue → triage within SLA → actions recorded | ☐ (step 0.10) | DSL | Time to triage (SG-11) |
| Account security | Lockouts (parents emailed for children), 2FA for staff, phone codes | ✅ | Security | Lockouts, 2FA coverage |

Status words as in [functionality-summary.md](./functionality-summary.md): ✅ built and tested end to end · ◐ partly built · ☐ not built yet.

## Part 16. The business prompt pack (BZ01–BZ45)

Run the prompts **in number order**. Each writes one business doc or one department playbook into `docs/business/`. Replace the `{{placeholders}}` from the filled brief (2.2) and append the business standing rules (16.1). Each prompt ends with a *Done when* check; do not move on until it passes. The prompts work for an AI assistant or a human team.

### 16.1 Business standing rules (append to every prompt)

```prompt
BUSINESS STANDING RULES
- Use the business brief (docs/business/00-business-brief.md) and the product brief as the single source of truth;
  if a fact is missing, list it under "Open questions" instead of inventing it.
- Every doc starts with: title, owner, last reviewed date, status, purpose (one sentence), related docs.
- Plain English, short sentences, tables for anything with more than three attributes, a "So what" summary at the top.
- Every number states its source, period and currency; separate recurring from non-recurring revenue; use the
  metric definitions in the metrics handbook (business guide Part 6).
- Every process names an owner, the steps, the tools, the time target and the record it leaves.
- Every target is specific, measurable and dated. Show base, downside and upside where money is involved.
- Respect the law of {{HQ}} and every market in {{MARKETS}}; flag anything that needs a lawyer's review.
- Children and personal data: follow the child safety policy and privacy programme for anything that touches users.
- No secrets, bank details, salaries of named people or personal data in shared docs.
- Update every related doc (index, KPI tree, risk register, policies index) in the same change; log the prompt
  and the reply in docs/PROMPT_LOG.md and docs/prompt-feedback.md.
- End with: what was written, open questions, decisions needed and who should approve.
```

### 16.2 Track BZ-A: foundations and strategy (BZ01–BZ10)

#### BZ01. Business brief

```prompt
Write docs/business/00-business-brief.md for {{SAAS_NAME}} using the 18 sections of the business brief template
(business guide 2.1). Use what we know: {{DOMAIN}}, segments {{SEGMENTS}}, ICP {{ICP}}, model {{MODEL}}, markets
{{MARKETS}}, team {{TEAM_SIZE}}, runway {{RUNWAY}}, North Star {{NORTH_STAR}}. Keep it to two pages. Mark every
assumption that has not been tested with customers as "Hypothesis" and list how and when we will test it.
Done when: all 18 sections filled or listed as open questions; the CEO can present it in 5 minutes.
```

#### BZ02. Vision, mission and values

```prompt
Write docs/business/strategy/vision-mission-values.md: a 10-year vision (one sentence), mission (one sentence),
4–6 values, each with "what it looks like" and "what it does not look like" examples, and how values are used in
hiring, reviews and decisions. Done when: each value can be tested in an interview question and a review question.
```

#### BZ03. Market and competition

```prompt
Write docs/business/strategy/market-and-competition.md for {{SAAS_NAME}} in {{MARKETS}}: TAM, SAM and SOM with a
bottom-up method and sources; segments and their size; buying process per segment; direct competitors,
substitutes and "do nothing" in a comparison table (price, features, strengths, weaknesses); our positioning and
moat; trends and why now; threats. Done when: every number has a source or a stated assumption, and the
positioning statement fits in one sentence.
```

#### BZ04. Business model and unit economics logic

```prompt
Write docs/business/strategy/business-model.md: revenue lines ({{MODEL}}), who pays, value metric, pricing logic,
cost of revenue items, gross margin target, CAC by channel, payback, LTV, cash timing (prepay, terms), and the
flywheel between segments. Include a one-page unit economics table per segment with base/downside/upside.
Done when: unit economics meet the targets in the brief or the gaps are explained with a plan.
```

#### BZ05. Annual plan and OKRs

```prompt
Write docs/business/strategy/annual-plan.md and okrs.md for {{SAAS_NAME}} for {{YEAR}}: 3–5 annual goals with
numbers, the quarterly milestones, and Q1 OKRs for every department in business guide 3.2 (3–5 objectives, each with
2–4 numeric key results, committed vs stretch marked). Link each key result to the KPI tree. Done when: every
department has OKRs, every key result is a number with an owner, and the sum of department plans reaches the goals.
```

#### BZ06. Organisation design

```prompt
Write docs/business/company/org-design.md: the five divisions and their departments (business guide 3.2), who owns
each department today at stage {{STAGE}} (3.3), the org chart now and at the next two stages, span-of-control rules,
and the hiring order for the next 18 months with triggers. Done when: no department lacks an owner and every hire
in the plan has a trigger and a budget line.
```

#### BZ07. RACI and decision rights

```prompt
Write docs/business/company/raci-and-decision-rights.md: approval limits for spending, hiring, pricing, discounts,
refunds, releases, contracts, data and safety incidents (adapt business guide 3.4 with limits {{LIMIT_1}} and
{{LIMIT_2}}), and the RACI for the core processes (3.5). Done when: every row has exactly one "A", and the board has
approved the limits.
```

#### BZ08. Operating rhythm

```prompt
Write docs/business/company/operating-rhythm.md: daily, weekly, monthly, quarterly and yearly meetings and reports
(business guide 4.1) with owner, attendees, agenda, inputs, outputs and the template each uses; the communication
rules (4.4); and the calendar for the first quarter. Done when: every meeting has a purpose, an owner and an output,
and no meeting exists without one.
```

#### BZ09. KPI tree and scorecard

```prompt
Write docs/business/company/kpi-tree.md: the North Star ({{NORTH_STAR}}), the driver metrics by funnel stage
(business guide 4.3), each with definition (from Part 6), owner, source system and query, current value, target and
review cadence; plus the weekly leadership scorecard (10–15 metrics, red/amber/green rules). Done when: every metric
can be produced from a system without manual guessing.
```

#### BZ10. Policies index

```prompt
Write docs/business/company/policies-index.md listing every policy in business guide Part 12 with owner, approver,
audience, status (exists / draft / missing), last review and next review dates. Then draft the three most urgent
missing policies (for a new company: child safety or user safety, information security, delegation of authority).
Done when: every policy has an owner and a date, and the urgent three are drafted for approval.
```

### 16.3 Track BZ-B: department playbooks (BZ11–BZ30)

Every department prompt uses the same skeleton. Run it once per department with the values below.

```prompt
Write docs/business/departments/{{DEPT_SLUG}}.md, the operating playbook for the {{DEPT_NAME}} department of
{{SAAS_NAME}} at stage {{STAGE}}. Use the ten-part shape: 1 Mission, 2 Owner and team (now and next stage),
3 KPIs and targets (definitions from the metrics handbook, numbers for the next 4 quarters), 4 Rhythm (meetings and
reports), 5 Core processes (each as numbered steps with owner, tool, time target and record), 6 Tools, 7 Docs owned,
8 First 90 days (week by week for the first month, then by fortnight), 9 When to hire (triggers and order),
10 Checklist (daily, weekly, monthly). Start from business guide section {{SECTION}} and adapt it to our segments
{{SEGMENTS}} and markets {{MARKETS}}. Add the handoffs with other departments from Part 15, the risks this department
owns (from the risk register) and its budget lines. Done when: a new hire could run the department's first month from
this doc alone, and its KPIs appear in the KPI tree.
```

| Prompt | `{{DEPT_NAME}}` | `{{DEPT_SLUG}}` | `{{SECTION}}` | Extra instruction |
|---|---|---|---|---|
| BZ11 | Executive office and strategy | `executive` | 5.1 | Include the board calendar and the CEO's weekly time split |
| BZ12 | Product management | `product` | 5.2 | Include the PRD template, RICE scoring sheet and the feedback loop |
| BZ13 | Engineering | `engineering` | 5.3 | Link every process to a0_saas_dev.md instead of repeating it; add on-call and DORA metrics |
| BZ14 | Design and research | `design-research` | 5.4 | Include the research consent form and usability test script |
| BZ15 | Data and analytics | `data` | 5.5 | Include the tracking plan and dashboard catalogue |
| BZ16 | IT, security and infrastructure | `security-it` | 5.6 | Include joiner/mover/leaver checklists and the security questionnaire answer bank |
| BZ17 | Marketing | `marketing` | 5.7 | Include the 12-month marketing calendar tied to our seasons and the channel test plan |
| BZ18 | Sales | `sales` | 5.8 | Include stage definitions, demo script, objection answers, proposal and pilot templates |
| BZ19 | Customer success | `customer-success` | 5.9 | Include the onboarding plan, health score model and QBR deck outline |
| BZ20 | Customer support | `support` | 5.10 | Include priorities, response targets, escalation matrix, top 30 macros and surge plan |
| BZ21 | Content and domain operations | `content` | 5.11 | Include the style guide, review workflow and quality metrics for our domain |
| BZ22 | Trust and safety | `trust-safety` | 5.12 | Include severity levels, the report-handling procedure and authorities to contact |
| BZ23 | Finance | `finance` | 5.13 | Include the chart of accounts outline, close checklist and tax calendar |
| BZ24 | Legal and compliance | `legal` | 5.14 | Include the contract templates list, compliance calendar and privacy request procedure |
| BZ25 | People and HR | `people` | 5.15 | Include levels, interview loop per role family and onboarding 30-60-90 plan |
| BZ26 | Operations and procurement | `operations` | 5.16 | Include the vendor register columns and procurement flow |
| BZ27 | Partnerships and business development | `partnerships` | 5.17 | Include the partner map and sponsorship packages |
| BZ28 | Revenue operations | `revops` | 5.18 | Include lifecycle stage definitions and commission plan rules |
| BZ29 | Community and events | `community-events` | 5.19 | Include the event playbook and competition rules outline |
| BZ30 | Investor relations and fundraising | `investor-relations` | 5.20 | Include the raise timeline and investor update template |

### 16.4 Track BZ-C: money (BZ31–BZ34)

#### BZ31. Financial model

```prompt
Build the financial model for {{SAAS_NAME}} (docs/business/finance/financial-model.xlsx plus a .md summary) with the
sheets in business guide 9.1: assumptions, bottom-up revenue by segment and plan, cost of revenue, headcount plan by
department, operating costs, monthly P&L for 24 months and yearly to 5 years, cash flow with collection timing,
balance sheet, unit economics and base/downside/upside scenarios, in {{CURRENCY}} with USD shown. Done when: runway
and default-alive status are visible on the dashboard sheet, and every assumption is sourced or marked as a guess.
```

#### BZ32. Budget and spending controls

```prompt
Write docs/business/finance/budget.md: the 12-month budget by department and month from the model, approval
limits (3.4), budget request process, cash buffer rule, monthly variance reporting, and the financial controls
in business guide 9.3 adapted to our team size. Done when: every department head has a budget line they own and
the controls name real people.
```

#### BZ33. Pricing book

```prompt
Write docs/business/finance/pricing-book.md using business guide Part 7: the value metric per segment, plans and
prices (monthly, yearly, termly), what each plan includes, discount rules and approvers, promotions, regional
prices, grandfathering and notice rules, refund rules, and the quarterly pricing review checklist. Done when: Sales,
Support and the website can answer any price question from this doc, and it matches the billing configuration.
```

#### BZ34. Month-end close and revenue recognition

```prompt
Write docs/business/finance/month-end-close.md: the 5-day close checklist (template 17.6), reconciliations (bank,
payment provider, payroll, receivables), revenue recognition rules for each revenue line, deferred revenue,
accruals, management accounts pack contents and the tax calendar for {{HQ}}. Done when: someone new could close a
month with this doc and the books tie to the billing system.
```

### 16.5 Track BZ-D: market and customers (BZ35–BZ38)

#### BZ35. ICP, personas, messaging and positioning

```prompt
Write docs/business/gtm/icp-and-personas.md and messaging-and-positioning.md: the ICP per segment (firmographics,
triggers, disqualifiers), buyer and user personas (jobs, pains, gains, objections, where they spend time), the
positioning statement, value propositions per persona with proof points, the message house, the tone of voice,
and the top 15 objections with answers. Use real customer quotes where we have them. Done when: Sales and Marketing
sign off and every claim has proof.
```

#### BZ36. Go-to-market and launch plan

```prompt
Write docs/business/gtm/launch-plan.md for {{SAAS_NAME}}: the sales motions per segment (business guide 8.1), the
first-100-customers plan (8.2), launch waves aligned with the product's feature switches, channel tests with
budgets and success thresholds, the 12-month marketing calendar, launch tiers and the readiness checklist (8.3),
and targets per month. Done when: each wave has dates, owners, budget and a go/no-go gate.
```

#### BZ37. Sales playbook

```prompt
Write docs/business/gtm/sales-playbook.md: pipeline stages with entry and exit criteria, qualification questions,
discovery and demo scripts per segment, pilot design (length, success criteria, price after), proposal template,
pricing and discount rules (from the pricing book), contract steps, hand-over to Customer Success (template 17.8),
forecast method, and weekly activity targets. Done when: a new rep can run a full deal with this doc.
```

#### BZ38. Customer success and support playbooks

```prompt
Write docs/business/customers/success-playbook.md and support-policy.md: onboarding plan per segment with a
time-to-first-value target, health score (template 17.15), adoption campaigns, QBR template, renewal timeline
(T−90 to T0), expansion plays, churn save and exit interview; and the support policy with channels, hours,
priorities, response and resolution targets, escalation matrix, refund handling, safety-report routing and
surge plans for our busy seasons. Done when: targets match the SLA in customer contracts.
```

### 16.6 Track BZ-E: legal, people, risk and governance (BZ39–BZ45)

#### BZ39. Legal and compliance pack

```prompt
Write docs/business/legal/compliance-register.md, privacy-programme.md and contracts-register.md for {{SAAS_NAME}}
in {{MARKETS}}: every legal document in business guide 10.1 with status and owner; the privacy programme steps in
10.2 (data inventory table, lawful bases, DPIA triggers, rights-request procedure, retention table, breach steps,
transfers); every licence, registration and filing with due dates (10.3); and the contracts register columns.
Flag every item that needs a qualified lawyer. Done when: the compliance calendar has no unknown dates.
```

#### BZ40. People handbook and hiring plan

```prompt
Write docs/business/people/handbook.md, hiring-plan.md and levels.md: how we work (values in practice, hours,
remote, communication), benefits and leave, conduct and grievance, the hiring process (scorecards, structured
interviews, references, vetting for roles that reach children), onboarding 30-60-90, one-to-ones, reviews and
promotion, levels and pay bands by role family, and the 18-month hiring plan from the budget. Done when: every
planned hire has a job description and scorecard (template 17.9).
```

#### BZ41. Risk register and business continuity

```prompt
Write docs/business/risk/risk-register.md and business-continuity.md: the top 15 risks across strategy, market,
finance, people, technology, security, safety, legal and operations scored by likelihood and impact (business guide
11.1), with owners, controls and triggers; incident severity levels (11.2); crisis communication steps (11.3); and
the continuity plan per scenario (11.4) with recovery targets and test dates. Done when: every risk ≥ 15 has a
board-visible plan and the continuity plan has a test date.
```

#### BZ42. Board pack and investor updates

```prompt
Create docs/business/board/board-pack-template.md (template 17.3) and investor-update-template.md (template 17.4),
then fill the first ones from our current numbers: highlights, KPIs vs plan, financials and runway, department
updates, risks, asks and decisions needed. Done when: the board pack can be produced in one day each quarter.
```

#### BZ43. Fundraising data room

```prompt
Write docs/business/board/data-room-index.md (template 17.12) and fill it: company documents, cap table, financials
and model, metrics and cohorts, customer contracts summary, product and technology overview (from the a0_saas_dev.md docs, functionality-summary.md),
security and privacy, team and HR, legal and IP, and the pitch deck outline. Mark each item ready / in progress /
missing. Done when: every "missing" item has an owner and a date before the raise starts.
```

#### BZ44. Monthly business review

```prompt
Using template 17.2, produce docs/business/strategy/business-review-{{YYYY-MM}}.md from our systems: scorecard vs
target, revenue and cohorts, funnel, product and quality, customers and support, people, finance and runway, risks,
department highlights, decisions needed and actions with owners and dates. Done when: every red metric has an
owner and an action, and last month's actions are closed or carried forward with a reason.
```

#### BZ45. Yearly business system refresh

```prompt
Review every doc in docs/business/ for {{SAAS_NAME}}: mark stale docs, update the business brief, strategy, org
design, decision rights, KPI tree, pricing book, policies, risk register and continuity plan for the stage we are
now in (business guide Part 14), and write next year's annual plan and budget (repeat BZ05 and BZ32). Done when:
no doc is older than 12 months and the board has approved the new plan.
```

## Part 17. Templates

### 17.1 OKR

```text
Department · Quarter · Owner
Objective 1: {{qualitative, inspiring}}           Type: committed | stretch
  KR1: {{metric}} from {{baseline}} to {{target}} by {{date}} · owner · score (0–1.0)
  KR2: …
  Initiatives: {{projects that move the KRs}}
Mid-quarter check: on track / at risk / off track and why
End-of-quarter score and lesson
```

### 17.2 Monthly business review (MBR)

```text
1. So what: three sentences on the month
2. Scorecard: 10–15 KPIs, target, actual, trend, red/amber/green
3. Revenue: MRR movement (new, expansion, contraction, churn), ARR, non-recurring, cohorts
4. Funnel: visits → sign-ups → activated → paid; leads → demos → pilots → won
5. Product and quality: releases, adoption, uptime, incidents, safety reports
6. Customers: health scores, at-risk accounts, renewals next 90 days, NPS/CSAT, top support themes
7. People: headcount vs plan, hires, exits, open roles, engagement signals
8. Finance: P&L vs budget, burn, runway, cash collection, default-alive check
9. Risks: register changes, anything scoring ≥ 15
10. Department highlights: one line each
11. Decisions needed (with options and recommendation)
12. Actions: owner, date; last month's actions closed?
```

### 17.3 Board pack (quarterly)

```text
Cover and agenda · CEO letter (one page: progress, concerns, asks) · KPIs vs plan (12 months of trends) ·
Financials (P&L, cash flow, balance sheet, runway, budget vs actual) · Revenue detail and cohorts ·
Product and technology (roadmap delivered, incidents, security) · Go-to-market · Customers · People and org ·
Risk register (≥ 15 scores) and compliance status · Fundraising · Resolutions to approve · Appendix
```

### 17.4 Investor update (monthly)

```text
Subject: {{SAAS_NAME}} update, {{month}}
Highlights (3) · Lowlights (2) · KPIs: ARR, growth %, customers, NRR, burn, runway, headcount ·
What we learned · Priorities next month · Asks (intros, hires, advice) · Thanks
```

### 17.5 Department playbook skeleton

```text
# {{Department}} playbook
Owner · Last reviewed · Status
1 Mission · 2 Owner and team · 3 KPIs and targets · 4 Rhythm · 5 Core processes · 6 Tools · 7 Docs owned ·
8 First 90 days · 9 When to hire · 10 Checklist · Handoffs (Part 15) · Risks owned · Budget lines
```

### 17.6 Month-end close checklist

```text
Day 1: cut-off; record all invoices and bills; payroll journal; payment provider settlements
Day 2: bank and payment provider reconciliations; receivables ageing; chase overdue
Day 3: deferred revenue and revenue recognition; accruals and prepayments; fixed assets
Day 4: review P&L and balance sheet vs budget and last month; explain variances > 10%
Day 5: management accounts; KPIs to the MBR; lock the period
Monthly: VAT, PAYE, withholding tax, pension filings on time
```

### 17.7 Quarterly business review with a customer (QBR)

```text
Goals they set at kickoff · Outcomes achieved (numbers, before/after) · Usage and adoption by group ·
Support summary · What is coming next (roadmap they care about) · Their plans next quarter · Our recommendations ·
Renewal and expansion discussion · Agreed actions with owners
```

### 17.8 Sales to customer success hand-over

```text
Customer · Contract (plan, seats, term, price, renewal date, special terms) · Decision maker and champion ·
Why they bought (in their words) · Success criteria and dates · Promises made · Risks · Technical set-up needs ·
Billing contact and payment terms · Kickoff date
```

### 17.9 Job description and interview scorecard

```text
Role · Level · Team · Reports to · Why this role now (trigger) · Outcomes in the first 12 months (3–5, measurable) ·
Responsibilities · Must-have skills · Nice-to-have · Values in practice · Pay band · Location and hours · Vetting needed
Scorecard: each outcome and value → interview stage that tests it → question → rating 1–4 with evidence
```

### 17.10 Decision record

```text
DR-NNN · Title · Date · Decider · Status (proposed / decided / reversed)
Context · Options considered (with cost and risk) · Decision · Why · Who is affected · How we will know it worked ·
Review date
```

### 17.11 Incident postmortem (blameless)

```text
Incident · Severity · Dates and duration · Owner
Summary · Impact (users, money, data, safety) · Timeline · Root causes (5 whys) · What went well · What went badly ·
Where we were lucky · Actions (owner, date, type: prevent / detect / respond) · Customer and regulator communication
```

### 17.12 Data room index

```text
1 Company: incorporation, constitution, registers, board minutes, cap table, previous rounds
2 Finance: model, management accounts (24 months), audited accounts, budget, tax filings
3 Metrics: KPI history, cohorts, unit economics, customer list (anonymised), pipeline
4 Customers: top contracts, standard terms, churn analysis, references
5 Product and technology: architecture, roadmap, security, privacy, uptime, IP ownership, open-source list
6 Team: org chart, key contracts, option plan, policies
7 Legal: material contracts, licences, disputes, trademarks, compliance register
8 Pitch: deck, memo, use of funds
```

### 17.13 Vendor assessment

```text
Vendor · Purpose · Owner · Data shared (personal? children? payment?) · Security evidence (certifications,
questionnaire) · DPA signed · Location of data · Cost and term · Exit plan · Approval (per 3.4)
```

### 17.14 Policy

```text
Policy name · Owner · Approved by · Effective date · Review date
Purpose · Scope (who and what) · Rules · Roles · Exceptions (who can approve) · Breaches and consequences ·
Related policies · Version history
```

### 17.15 Customer health score

```text
Usage (40%): active seats ÷ paid seats; weekly activity trend
Outcomes (25%): agreed success criteria met (e.g. learning gains, teacher time saved)
Support (10%): open P1/P2 tickets; CSAT
Relationship (15%): champion engaged; executive sponsor; NPS
Payment (10%): paid on time
Green ≥ 75 · Amber 50–74 · Red < 50 → red triggers a save plan within 5 working days
```

### 17.16 Campaign brief

```text
Campaign · Segment and persona · Goal and target metric · Message and offer · Channels · Assets · Budget cap ·
Dates · Owner · Legal/claims check · Measurement and review date
```

### 17.17 Budget request

```text
Request · Department · Amount and timing · Problem it solves · Expected return (metric and number) ·
Alternatives considered · Risk of not doing it · Approver (per 3.4)
```

## Part 18. Calendars

### 18.1 The first 90 days of a new SaaS company

| Week | Business (this guide) | Product (a0_saas_dev.md) |
|---|---|---|
| 1 | Business brief (BZ01); founders' agreement; entity, bank, tax registration | Product brief; doc tree (D01–D05) |
| 2 | Vision and values (BZ02); market and competition (BZ03); 20 customer interviews | System design, roles, value pathways (D06–D12) |
| 3 | Business model (BZ04); decision rights (BZ07); operating rhythm (BZ08) | Remaining docs (D13–D30) |
| 4 | KPI tree (BZ09); policies index and urgent policies (BZ10); legal pages drafted (BZ39) | Public pages F01–F10 |
| 5–6 | Financial model (BZ31); budget and controls (BZ32); pricing book (BZ33) | Public pages F11–F25 |
| 7–8 | ICP and messaging (BZ35); launch plan (BZ36); design partners signed | Backend B01–B10 |
| 9–10 | Sales playbook (BZ37); CS and support playbooks (BZ38); help centre | Backend B11–B20; API A01–A10 |
| 11 | Department playbooks for the departments active now (BZ11–BZ30); risk register and BCP (BZ41) | Payments, AI, admin (P5, P7, P8) |
| 12 | Hiring plan and handbook (BZ40); board and investor templates (BZ42) | Quality, DevOps (P9, P10) |
| 13 | First MBR (BZ44); launch gate review (19.1) | Docs refresh, launch readiness (P11, P12) |

### 18.2 The first year, month by month (IQSkool)

| Month | Focus | Key outputs |
|---|---|---|
| 1 | Foundations | Entity, briefs, docs, design partners, first pilots signed |
| 2 | Build and pilot prep | MVP modules on staging; pilot schools onboarded; support and safety basics |
| 3 | Pilots live | 10 pilot schools; activation measured; weekly feedback |
| 4 | Convert pilots | Pilot-to-paid; pricing tested; first case study |
| 5 | Family launch | Family plan; referral programme; exam-season campaign |
| 6 | First hires | Sales lead, CSM; playbooks handed over; mid-year review |
| 7 | Olympiad build-up | Sponsors signed; rules published; registrations open |
| 8 | Olympiad season 1 | Event delivered safely; results and certificates; sponsor reports |
| 9 | Scale one channel | School field sales; partner channel tested; content coverage complete |
| 10 | Teachers | EdNet Pro; teacher circles; tutor marketplace pilot |
| 11 | Raise prep | Data room complete; investor pipeline; audit-ready books |
| 12 | Seed round and plan | Seed closed; year-2 plan and budget; strategy offsite |

### 18.3 The yearly operating calendar

| Month | Company | Finance and legal | People |
|---|---|---|---|
| January | Kick-off all-hands; Q1 OKRs | Year-end close; audit starts | Hiring plan launched |
| February | — | — | — |
| March | Q1 review; board meeting | Audit sign-off | — |
| April | Q2 OKRs | Insurance review | Engagement survey |
| May | — | — | — |
| June | Q2 review; board; mid-year strategy check | Company income tax filing (Nigeria: within 6 months of year-end) | Mid-year reviews |
| July | Q3 OKRs | — | Pay review (if half-yearly) |
| August | — | — | — |
| September | Q3 review; board | Budget preparation starts | — |
| October | Q4 OKRs; strategy offsite | Draft budget | Promotion calibration |
| November | Annual plan drafted | Budget approved by board | Year-end reviews |
| December | Year review all-hands | Year-end preparation | Policies re-acknowledged |

Add the seasons of your market: for IQSkool, term starts (September, January, April), exam seasons (WAEC May–June, JAMB March–April) and the Olympiad season.

## Part 19. Checklists

### 19.1 Commercial launch gate (go / no-go)

| Area | Must be true |
|---|---|
| Product | [launch-checklist.md](./launch-checklist.md) signed; feature switches set; status page live |
| Pricing and billing | Pricing book approved; billing tested end to end (pay, renew, refund, invoice, receipt) |
| Legal | Terms, privacy, cookies, child safety, refund policy published; customer agreement and DPA ready |
| Safety | Safeguarding officer named; reporting flow tested; moderators trained |
| Support | Help centre with top 30 answers; ticket system; rota and response targets; macros |
| Sales and CS | Playbooks; demo environment; onboarding plan; hand-over template |
| Marketing | Messaging approved; website converting; launch plan with budget caps |
| Finance | Bank, payment provider, accounting connected; reconciliation tested; tax registered |
| Security | 2FA everywhere; backups restored once; incident plan; pen test or review done |
| Data | KPI scorecard live; activation and funnel tracked |
| People | Everyone knows their role in launch week; on-call rota |
| Leadership | Go/no-go meeting held; decision recorded |

### 19.2 Quarterly checklist

OKRs scored and set · Board pack sent · Access review done · Pricing review · Risk register re-scored · Policies due for review updated · QBRs with top customers held · Forecast updated · Hiring plan checked against budget · Customer and staff surveys reviewed.

### 19.3 Year-end checklist

Accounts closed and audit scheduled · Tax filings planned · Statutory returns filed · Budget and annual plan approved · Pay review done · Insurance renewed · Contracts and vendors reviewed · Policies re-approved and acknowledged · BCP and incident drills done · Data protection audit filed · Trademarks and domains renewed · Docs refresh (BZ45) done.

### 19.4 Due diligence readiness (any time)

Cap table clean and matching legal records · All staff and contractors have IP assignment · Board minutes complete · Customer contracts signed and stored · Revenue reconciles from billing to accounts · Open-source licences checked · Privacy and security documented · No undisclosed disputes · Data room index current.

## Part 20. Glossary

| Term | Meaning |
|---|---|
| ARR / MRR | Annual / monthly recurring revenue (Part 6.1) |
| ARPA | Average revenue per account |
| CAC | Customer acquisition cost |
| LTV | Lifetime value of a customer (gross margin basis) |
| NRR / GRR | Net / gross revenue retention |
| ICP | Ideal customer profile |
| MQL / SQL | Marketing-qualified / sales-qualified lead |
| QBR / MBR | Quarterly business review (with a customer) / monthly business review (internal) |
| OKR | Objectives and key results |
| RACI | Responsible, accountable, consulted, informed |
| DPA / DPIA / DPO | Data processing agreement / data protection impact assessment / data protection officer |
| SLA | Service level agreement |
| BCP | Business continuity plan |
| Burn multiple | Net burn ÷ net new ARR |
| Default alive | At current growth and costs, the company reaches profit before cash runs out |
| Design partner | Early customer who shapes the product in return for early access or a lower price |
| Four-eyes | Two people needed to complete a sensitive action (payments, data exports) |
| North Star | The one metric that best captures the value customers get |

## Part 21. Prompt history

The prompts that produced and reshaped this guide, kept word for word. Full history with interpretations: [PROMPT_LOG.md](./PROMPT_LOG.md).

```text
Now write the complete business guide doc that can also be used just like this saas guide in a new project also
for the ops in every dept and division and add any other areas and info needed to manage a new saas to completene
the saas dev guide . Ensure the 2 files are complete and can be used to start any saas and operate it
successfully - make them the ultimate guides
```

```text
Now update the new_saas_dev_guide and new_saas_business_guide doc (rename them into a0_saas_dev, a0_saas_biz) and
then ensure they integrate all modifications in this saas so that the guide wil be a reliable guide to be used to
start this saas anytime there is need for it - for docs, scafold, frontend, backend, api and all functionalities or
integrated services and business process.
- ensure the files are professional enough for premium saas with clear workflow. Avoid all overlaps and any
  ambiguity and foluc on the existing tech stack and deployment for local- cpanel vps-docker and even cloud options.
```

