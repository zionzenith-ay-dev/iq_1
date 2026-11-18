# IQSkool — Product Brief

> Owner: Lead Product Developer · Last reviewed: 2026-11-18 · Status: Current
> Purpose: the single input every other doc and prompt reads. Related: [CLIENT_REQUIREMENTS.md](./CLIENT_REQUIREMENTS.md) · [a0_dev.md](./a0_dev.md) · [value-pathways.md](./value-pathways.md)

## 1. Name, domain and promise

**IQSkool** — EdTech SaaS. *Learn, practise, compete and teach better, in one safe account for families and schools.* For learners aged **5–18** in Nigeria, the rest of Africa and the diaspora, and for the educators who teach them.

## 2. Problems

| Problem | Who has it | What it costs today |
|---|---|---|
| Parents can't see real learning progress until termly report cards | Parents | Problems found too late; money spent on extra lessons that may not help |
| Revision is unstructured; homework help is unreliable | Learners 5–18 | Poor grades, stress |
| Exam practice is scattered, paper-based and not personalised (JAMB is CBT) | WAEC, NECO, JAMB, BECE, Common Entrance, IGCSE, A-Level, SAT candidates | Repeated sittings cost ₦20,000–₦50,000 each plus a lost year |
| Children meet technology late and only in theory | Parents, schools | Lost future skills and earnings |
| Screen time is passive; few safe, skill-building games | Parents | No skill gain |
| Competitions are local, paper-based and hard to join | Schools, learners, sponsors | Limited recognition |
| Teachers lack time, tools, fair appraisal and recognised growth | Teachers, school leaders | 10+ hours a week on planning and marking |

## 3. Customers and markets

- **Families** in Nigerian cities first (Lagos, Abuja, Port Harcourt, Ibadan, Kano, Enugu), then Ghana, Kenya and the diaspora (UK, US, Canada).
- **Schools**: private and mission schools (200–2,000 learners); public schools through sponsors and state programmes.
- **Educators**: teachers, tutors, mentors and school leaders (EdNet).
- Currency ₦ first; GHS, KES, GBP, USD, EUR later. English first; Nigerian Pidgin, Yoruba, Igbo, Hausa and French next.

## 4. Users and roles

Learner (5–12 parent-controlled; 13–18), parent/guardian, teacher, school admin, appraiser, tutor, judge, creator, sponsor; staff roles (admin, content, game master, safeguarding, support, finance, ML). Full matrix: [roles.md](./roles.md).

## 5. Modules

| Module | Job to be done | Version 1 features | Launch |
|---|---|---|---|
| **StudyMate** | Master school subjects | Four levels (Elementary, Middle School, High School, A-Level), diagnostic, roadmap, lessons, adaptive practice, spaced review, labs | Phase 1 |
| **TechKids** | Build real tech skills | 23 courses from Scratch to AI Engineering, including data analysis, networking, IoT and robotics, project management, business development and business intelligence, in-browser labs, Kanban projects, portfolio | Phase 1 |
| **ExamPrep** | Pass the exams that matter | Item bank, CBT simulator, timed mocks, gap analysis, predicted score | Phase 2 |
| **MindGames** | Safe brain training | Chess, Q-Maths Quest, Q-Code Quest, an original word-tile game, Q-Lang; ratings and leagues | Phase 2–3 |
| **Olympiad** | Compete and get recognised | Daily to national challenges, live contests, ratings, certificates | Phase 3 |
| **EdNet** | Grow every educator | Resources, productivity tools, CPD and certification (phase 2); appraisal and Ed-Connect (phase 3); marketplace (phase 4) | Phase 2–4 |
| **Resource Hub** | Trusted books, software and ed-tools | Public catalogue (live); library, eBook reader, licences, own-item purchases and affiliate partner picks for adults (phase 2) | Phase 0 / 2 |

## 6. Value pathways

Study and pass · Learn and build · Think and compete · Teach and grow — see [value-pathways.md](./value-pathways.md).

## 7. Business model and prices (NGN)

| Plan | Price |
|---|---|
| Free | ₦0 |
| Pro (per learner) | ₦4,500 / month |
| Elite (per learner) | ₦6,500 / month |
| Genius (per learner) | ₦9,000 / month |
| Family (2 children) | ₦7,500 / month |
| Family Plus (3–5 children) | ₦12,500 / month |
| Teacher Pro | ₦5,000 / month |
| School | ₦3,500 per learner per year |

6 months −10%, 12 months −20%. Other revenue: Olympiad entries, CPD and certification fees, Resource Hub one-off items and affiliate commissions, sponsorships, marketplace commissions (phase 4).

## 8. Competitors and edge

| Competitor type | Their strength | Our edge |
|---|---|---|
| Global coding and learning apps | Polished content | Local curricula, exams, prices and payments |
| Local exam-prep apps | Past questions | Full learning path, CBT simulation, safety, parent view |
| Chess and puzzle apps | Great games | Tied to learning and school, child-safe |
| Paper olympiads | Prestige | Online reach, ratings, verifiable certificates |
| Teacher tools | Single features | Appraisal + CPD + resources + productivity in one place |

## 9. Launch waves

Phase 0 foundation → Phase 1 MVP (StudyMate, TechKids, parents) → GA 19 April 2027 → Phase 2 (ExamPrep, Chess, Q-Maths, AI tutor, EdNet v1) → Phase 3 (Olympiad, quests, EdNet v2) → Phase 4 (marketplaces). Hidden features use feature switches with early access for pilot schools. Detail: [a0_dev.md](./a0_dev.md).

## 10. Success metrics

| Metric | Month 3 after GA | Month 12 after GA |
|---|---|---|
| **North star:** weekly active learners completing a practice session | 1,000 | 5,000 |
| Paying households | 300 | 1,500 |
| Paying schools | 10 | 40 |
| Mock readiness improvement after 6 weeks | +10 points | +15 points |
| Teacher weekly active rate (EdNet) | 30% | 40% |
| Monthly household retention | 85% | 90% |
| Parent satisfaction | 4.3 / 5 | 4.5 / 5 |

## 11. Brand

Friendly, encouraging, never shaming; reading age 9 on learner screens. Primary pink `#DB2E9A` (until the new identity, D-12). See [brand-and-design-system.md](./brand-and-design-system.md).

## 12. Technology

PHP 8.3 + MariaDB 11.8, server-rendered pages, no framework; Redis; Nginx + PHP-FPM; PWA + Android TWA; Paystack, Flutterwave, Stripe; Termii SMS, WhatsApp Business; **self-hosted open-weight AI models only**. See [ARCHITECTURE.md](./ARCHITECTURE.md).

## 13. Constraints

NDPA 2023, UK GDPR and Children's Code, COPPA; parental consent for under-13s; no ads to children; licensed exam content only; patchy connectivity and low-end Android devices; small team.

## 14. Risks

Child safety · content licensing · willingness to pay · AI quality and GPU cost · scope across six modules · founder/team overload. Register: [CLIENT_REQUIREMENTS.md §18](./CLIENT_REQUIREMENTS.md).

## 15. Out of scope for version 1

Native iOS app (PWA first), live video classes at scale, university courses, real-money prizes, free chat between unrelated children, third-party AI APIs.

## Decisions still open

D-02 non-NGN prices · CPD and exam fees · Olympiad entry fees · D-11 CPD accreditation · D-12 logo · D-13 mailbox · TechKids tiers and ages per course.
