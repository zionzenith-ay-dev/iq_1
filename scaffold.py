#!/usr/bin/env python3
"""
IQSkool scaffold — the single source of truth for the project's file tree.

It creates every folder and file the SaaS needs, each filled with a PLACEHOLDER
(a header saying what the file is for, which step builds it, and {{PLACEHOLDER}}
markers), never real implementation code. Existing files are never overwritten.

Generated docs (always rewritten, never edit by hand):
  docs/file-plan.tsv, docs/file-structure.md, docs/dev-stages.md,
  docs/dashboards.csv, docs/dashboards-backend.csv

Usage:
  python3 scaffold.py            create missing files, regenerate generated docs
  python3 scaffold.py --dry-run  show what would be created
  python3 scaffold.py --check    exit 1 if any planned file is missing (for CI)
  python3 scaffold.py --list     print every planned path with phase and step
  python3 scaffold.py --phase 1  only create files for phases 0..1

Decisions baked in (docs/a0_dev.md §1): PHP 8.3 + MariaDB 11.8, server-rendered
pages, no framework; self-hosted AI only; IQSkool / Olympiad / EdNet; ages 5–18.
"""
from __future__ import annotations

import argparse
import json
import re
import sys
from dataclasses import dataclass, field
from pathlib import Path

ROOT = Path(__file__).resolve().parent
TODAY = "2026-11-18"

# --------------------------------------------------------------------------------------
# Steps (docs/a0_dev.md) — used for headers and docs/dev-stages.md
# --------------------------------------------------------------------------------------
STEPS: dict[str, tuple[str, str]] = {
    "0.1": ("Docs and repository bootstrap", "scaffold.py creates the skeleton; README links every doc; ADRs 001–003 exist"),
    "0.2": ("Development environment and CI", "docker compose serves a page on localhost:8080; CI green"),
    "0.3": ("Core includes", "Unit tests cover every helper; architecture check runs in CI"),
    "0.4": ("Foundation database", "Fresh install from install.sql works; seeds load; data dictionary generated"),
    "0.5": ("Design system and layouts", "Gallery shows every component in every band; no axe violations"),
    "0.6": ("Public website", "Every public URL renders, passes accessibility/mobile checks, is in the sitemap"),
    "0.7": ("Authentication and consent", "Feature tests for every auth path pass; audit entries written"),
    "0.8": ("Dashboard shells and account pages", "Each role sees only its menu; wrong role gets 403"),
    "0.9": ("Billing and entitlements", "Paid/failed/duplicate/refund/renewal/family-limit tests pass; reconciliation = 0"),
    "0.10": ("Admin basics, safeguarding and support", "Every admin action audited; safeguarding SLA timers"),
    "1.1": ("Curriculum, content and authoring studio", "Author publishes a lesson and 20 items through review"),
    "1.2": ("StudyMate", "Diagnostic → roadmap → practice works on a 2 GB phone on 3G; mastery tested"),
    "1.3": ("TechKids", "Learner finishes Scratch and Python exercises offline; project submitted; portfolio approved"),
    "1.4": ("Learner home, gamification, notifications", "Rewards idempotent; no direct notifications to under-13s"),
    "1.5": ("Parent dashboard and weekly report", "Correct progress for 2 children; report sent via WhatsApp"),
    "1.6": ("PWA, offline and Android wrapper", "Practice works offline and syncs without duplicates; TWA approved"),
    "1.7": ("Classroom basics for pilot schools", "Teacher sees results of a code-joined class within 1 minute"),
    "L.1": ("Hardening (launch)", "No Sev-1/2; pen-test highs fixed; restore within RPO/RTO"),
    "2.1": ("ExamPrep", "1,000 simulated candidates; autosave p95 < 250 ms"),
    "2.2": ("Realtime server and MindGames v1", "500 concurrent games; server rejects illegal moves"),
    "2.3": ("Self-hosted AI platform and AI tutor beta", "Eval gate passed; AI off during CBT/contests; egress blocked"),
    "2.4": ("EdNet v1", "Plan with AI, assign resource, approve report comments, verify certificate"),
    "2.5": ("Schools at scale and bulk plans", "600-learner school invoiced ₦2,100,000/year; seats reassignable"),
    "2.6": ("App and partner API foundation", "Every endpoint tested against openapi.yaml"),
    "2.7": ("Resource Hub (eBooks, software, ed-tools; own and affiliate)", "Own eBooks readable offline; affiliate catalogue with disclosures; affiliate links shown to adults only; commissions reconciled"),
    "3.1": ("Olympiad", "Season 1 end to end; 10,000 contestants in load test"),
    "3.2": ("Code runner and TechKids Elite/Genius", "Sandbox escape and exhaustion tests pass"),
    "3.3": ("Q-Code Quest, word-tile game, Q-Lang", "Server replay for stars; tile bag never sent to client"),
    "3.4": ("EdNet v2: appraisal and Ed-Connect", "5 schools complete an appraisal cycle; learners blocked from Ed-Connect"),
    "3.5": ("Partner API, integrations, regional content", "Partner roster sync works; GBP/USD checkout works"),
    "3.6": ("Production areas (P15–P20)", "All P15–P20 done-when checks recorded"),
    "4.x": ("Ecosystem (year 2)", "Per-feature gates"),
}

# --------------------------------------------------------------------------------------
# Domain data supplied by the client
# --------------------------------------------------------------------------------------
# TechKids courses: (slug, title, min_age, max_age, tier), in the client's order (16 Dec 2026).
# Tier and level group the courses (Pro-1 … Genius); each course is a one-off add-on with its own fee.
TECHKIDS_COURSES = [
    ("computer-literacy", "Computer Literacy and Microsoft Office", 8, 18, "pro"),
    ("scratch", "Scratch Programming", 5, 11, "pro"),
    ("business-development", "Business Development and Entrepreneurship", 14, 18, "pro"),
    ("python", "Python Programming", 9, 18, "pro"),
    ("web-design", "Web Design (HTML, CSS, JavaScript)", 10, 18, "pro"),
    ("app-design", "App Design (UI/UX and prototyping)", 11, 18, "pro"),
    ("digital-marketing", "Digital Marketing for Young Entrepreneurs", 14, 18, "pro"),
    ("mobile-app-development", "Mobile App Development", 13, 18, "pro"),
    ("data-analysis", "Data Analysis (spreadsheets to dashboards)", 12, 18, "elite"),
    ("graphics-design", "Graphics Design", 10, 18, "elite"),
    ("media-production", "Media Production (video, audio, animation)", 12, 18, "elite"),
    ("project-management", "Project Management", 13, 18, "elite"),
    ("networking", "Computer Networking", 13, 18, "elite"),
    ("java", "Java Programming", 13, 18, "elite"),
    ("iot-and-robotics", "IoT and Robotics (virtual and kits)", 8, 18, "elite"),
    ("business-intelligence", "Business Intelligence (Power BI-style dashboards)", 15, 18, "elite"),
    ("game-development", "Game Development", 12, 18, "elite"),
    ("ai-engineering", "AI Engineering", 15, 18, "genius"),
    ("cloud-computing", "Cloud Computing", 15, 18, "genius"),
    ("cybersecurity", "Cybersecurity", 14, 18, "genius"),
    ("data-science", "Data Science", 15, 18, "genius"),
    ("sysadmin", "System Administration (Linux and servers)", 15, 18, "genius"),
    ("web3", "Web3 (blockchain, smart contracts, dApps)", 16, 18, "genius"),
]

TECHKIDS_LEVELS = {  # slug -> level inside the tier (Pro-1, Pro-2, Elite-1, Elite-2; Genius has one level) — client, 16 Dec 2026
    "computer-literacy": 1,
    "scratch": 1,
    "business-development": 1,
    "python": 1,
    "web-design": 2,
    "app-design": 2,
    "digital-marketing": 2,
    "mobile-app-development": 2,
    "data-analysis": 1,
    "graphics-design": 1,
    "media-production": 1,
    "project-management": 1,
    "networking": 2,
    "java": 2,
    "iot-and-robotics": 2,
    "business-intelligence": 2,
    "game-development": 2,
    "ai-engineering": 1,
    "cloud-computing": 1,
    "cybersecurity": 1,
    "data-science": 1,
    "sysadmin": 1,
    "web3": 1,
}

# StudyMate levels: (slug, title, classes, ages, subjects)
STUDYMATE_LEVELS = [
    ("elementary", "Elementary", "Nursery 3 – Primary 6", "5–11",
     ["mathematics", "english-language", "basic-science-technology", "social-studies",
      "verbal-reasoning", "quantitative-reasoning", "cultural-and-creative-arts"]),
    ("middle-school", "Middle School", "JSS 1–3", "11–14",
     ["mathematics", "english-language", "basic-science", "basic-technology", "social-studies",
      "business-studies", "computer-studies", "french", "civic-education"]),
    ("high-school", "High School", "SSS 1–3", "14–18",
     ["mathematics", "further-mathematics", "english-language", "physics", "chemistry", "biology",
      "economics", "government", "literature-in-english", "geography", "accounting",
      "computer-science", "agricultural-science", "civic-education"]),
    ("a-level", "A-Level", "A-Level (AS and A2)", "16–18",
     ["mathematics", "further-mathematics", "physics", "chemistry", "biology", "economics",
      "computer-science", "english-literature"]),
]

# ExamPrep exams: (slug, title, level)
EXAMS = [
    ("common-entrance", "Common Entrance (NCEE)", "elementary"),
    ("bece", "BECE", "middle-school"),
    ("waec-wassce", "WAEC WASSCE", "high-school"),
    ("neco-ssce", "NECO SSCE", "high-school"),
    ("jamb-utme", "JAMB UTME (CBT)", "high-school"),
    ("post-utme", "Post-UTME", "high-school"),
    ("igcse", "IGCSE / GCSE", "high-school"),
    ("a-level", "A-Level", "a-level"),
    ("sat", "SAT", "high-school"),
]

MINDGAMES = [("chess", "Chess", 2), ("qmaths", "Q-Maths Quest", 2), ("qcode", "Q-Code Quest", 3),
             ("words", "Word-tile game (original IQSkool game)", 3), ("qlang", "Q-Lang", 3)]

EDNET_CPD_COURSES = ["safeguarding-essentials", "teaching-coding", "assessment-and-marking",
                     "classroom-management", "differentiated-instruction", "ai-in-the-classroom"]

AI_PROMPTS = ["sys.base_child_safety", "tutor.socratic", "hint.ladder", "code.feedback", "essay.feedback",
              "homework.explain", "safety.classify", "safety.supportive_reply", "report.parent_weekly",
              "content.item_draft", "content.distractors", "translate.draft", "qlang.coach",
              "ednet.lesson_plan", "ednet.report_comment", "ednet.appraisal_summary"]

LOCALES = ["en", "pcm", "yo", "ig", "ha", "fr", "sw"]

# --------------------------------------------------------------------------------------
# File model
# --------------------------------------------------------------------------------------
@dataclass
class Entry:
    path: str
    kind: str          # page, handler, api, include, migration, seed, template, test, doc, content, ...
    phase: int
    step: str
    desc: str
    meta: dict = field(default_factory=dict)


ENTRIES: list[Entry] = []


def add(path: str, kind: str, phase: int, step: str, desc: str, **meta) -> None:
    ENTRIES.append(Entry(path, kind, phase, step, desc, meta))


# --------------------------------------------------------------------------------------
# 1. Pages (one PHP file per URL in public/)
# --------------------------------------------------------------------------------------
# (url, roles, phase, step, purpose, spec)
PAGES: list[tuple[str, str, int, str, str, str]] = []


def P(url, roles, phase, step, purpose, spec="docs/a0_dev.md §9"):
    PAGES.append((url, roles, phase, step, purpose, spec))


# Public website
for url, purpose in [
    ("/", "Home: hero, six modules, value pathways, pricing preview (individual + bulk), FAQ"),
    ("/studymate", "StudyMate landing page (Elementary, Middle School, High School, A-Level)"),
    ("/techkids", "TechKids landing page"),
    ("/techkids/courses", "TechKids course library by tier and age, from tk_courses"),
    ("/techkids/course", "Public course detail (?slug=)"),
    ("/examprep", "ExamPrep landing page"),
    ("/examprep/exam", "Public exam page (?slug=): format, syllabus, sample, plans"),
    ("/olympiad", "Olympiad landing page"),
    ("/mindgames", "MindGames landing page"),
    ("/ednet", "EdNet landing page for educators and schools"),
    ("/resource-hub", "Resource Hub: eBooks, software and ed-tools (IQSkool and partner picks)"),
    ("/resource-hub/item", "Resource detail (?slug=): own item or affiliate pick with disclosure"),
    ("/pricing", "Pricing tabs: individual (Pro/Elite/Genius), families, teachers, schools — from cat_prices"),
    ("/how-it-works", "Journeys per audience"),
    ("/parents", "Audience page for parents"),
    ("/schools", "Audience page for schools + demo request form"),
    ("/teachers", "Audience page for teachers + sign-up"),
    ("/about", "Mission, team, partners"),
    ("/careers", "Open roles"),
    ("/contact", "Contact and sales form"),
    ("/help", "Help centre home with search"),
    ("/help/article", "Help article (?slug=)"),
    ("/blog", "Blog list"),
    ("/blog/post", "Blog post (?slug=)"),
    ("/legal/terms", "Terms of service"),
    ("/legal/privacy", "Privacy notice"),
    ("/legal/cookies", "Cookie notice"),
    ("/legal/children-privacy", "Children's privacy notice for parents"),
    ("/legal/refunds", "Refund policy"),
    ("/legal/acceptable-use", "Acceptable use policy"),
    ("/legal/dpa", "Data-processing agreement for schools (accepted on /school/data)"),
    ("/search", "Site search (MariaDB FULLTEXT)"),
    ("/status", "Service status"),
    ("/changelog", "Release notes"),
    ("/newsletter", "Newsletter: confirm or unsubscribe from the emailed link (double opt-in, adults only)"),
]:
    P(url, "public", 0, "0.6", purpose, "docs/ARCHITECTURE.md §6")
for slug, title, classes, ages, _ in STUDYMATE_LEVELS:
    P(f"/studymate/{slug}", "public", 0, "0.6", f"StudyMate {title} ({classes}, ages {ages}) public page")

# Auth and checkout
for url, purpose in [
    ("/register", "Register: parent, student 13–18, teacher, tutor, school or club"), ("/verify-email", "Email verification"),
    ("/verify-phone", "Phone OTP (SMS/WhatsApp)"), ("/login", "Sign in (password or email code)"),
    ("/2fa", "Second factor"), ("/forgot-password", "Request password reset"),
    ("/reset-password", "Set new password"), ("/parent-consent", "Verifiable parental consent"),
    ("/child-login", "Child sign-in on a trusted device: profile picker + PIN or picture password"),
    ("/class-login", "Class code + picture password"),
    ("/auth/oauth", "Start Google / Facebook / LinkedIn sign-in (state, nonce, PKCE)"),
    ("/auth/oauth/callback", "Social sign-in callback: verify state, exchange code, sign in or link"),
    ("/auth/social-complete", "Finish a new account after social sign-in (role, age, terms)"),
    ("/dev/oauth", "LOCAL ONLY fake identity provider for testing social sign-in"),
    ("/dev/paystack", "LOCAL ONLY Paystack test checkout (mock gateway when no PAYSTACK_SECRET)"),
    ("/dev/login", "DEMO one-click sign-in for every demo account and the Paystack demo families (local and staging only)"),
]:
    P(url, "public", 0, "0.7", purpose, "docs/API.md §3")
P("/checkout", "guardian, teacher, school_admin", 0, "0.9", "Checkout from the price book", "docs/ARCHITECTURE.md §9.4")
P("/checkout/return", "guardian, teacher, school_admin", 0, "0.9", "Payment return and verification")

# Signed-in dashboards: every role's sidebar and inner pages come from config/dashboards.json (single source of
# truth shared with includes/dashboard_functions.php). Each page is generated as a working dashboard placeholder.
DASHBOARDS = json.loads((ROOT / "config/dashboards.json").read_text(encoding="utf-8"))
_dash_roles: dict[str, list[str]] = {}
_dash_items: dict[str, dict] = {}
for _role, _def in list(DASHBOARDS["roles"].items()) + [("all signed-in", DASHBOARDS["account"])]:
    for _g in _def["groups"]:
        for _it in _g["items"]:
            _dash_items.setdefault(_it["path"], _it)
            _dash_roles.setdefault(_it["path"], []).append(_role)


def _step_phase(step: str) -> int:
    return 1 if step == "L.1" else (4 if step.startswith("4") else int(step.split(".")[0]))


DASHBOARD_URLS = set(_dash_items)
for _path, _it in _dash_items.items():
    P(_path, ", ".join(sorted(set(_dash_roles[_path]))), _step_phase(_it["step"]), _it["step"], _it["summary"],
      "config/dashboards.json · docs/roles.md")

# Other signed-in and public pages that are not dashboard sidebar items
P("/verify-certificate", "public", 2, "2.4", "Public certificate verification (EdNet IQS- codes, Olympiad OL- codes)")
P("/certificate", "public", 2, "2.4", "Printable signed EdNet course certificate (?code=)")
P("/report", "public (link holder)", 1, "1.5", "Read-only shared progress report (?t=), first name only, expiring link")
P("/olympiad/event", "public", 3, "3.1", "Public Olympiad event (?slug=)")
P("/leaderboard", "public", 3, "3.1", "Public leaderboards (display names only)")
P("/developers", "public", 3, "3.5", "Developer portal")

# Errors and SEO
for code in ["404", "403", "419", "500", "503"]:
    add(f"public/errors/{code}.php", "page", 0, "0.6", f"Branded {code} error page", url=f"(error {code})", roles="public",
        spec="docs/ARCHITECTURE.md §6")
add("public/sitemap.xml.php", "page", 0, "0.6", "Generated sitemap.xml", url="/sitemap.xml", roles="public", spec="F24")
add("public/robots.txt", "text", 0, "0.6", "robots.txt")
add("public/manifest.webmanifest", "json", 1, "1.6", "PWA manifest")
add("public/sw.js", "js", 1, "1.6", "Service worker: shell cache, content packs, offline answer queue")

# Resolve page URLs to files: a URL that is a prefix of another becomes <url>/index.php
_urls = [p[0] for p in PAGES]


def page_file(url: str) -> str:
    if url == "/":
        return "public/index.php"
    has_children = any(u != url and u.startswith(url + "/") for u in _urls)
    return f"public{url}/index.php" if has_children else f"public{url}.php"


for url, roles, phase, step, purpose, spec in PAGES:
    add(page_file(url), "page", phase, step, purpose, url=url, roles=roles, spec=spec)

# --------------------------------------------------------------------------------------
# 2. Handlers (POST-only)
# --------------------------------------------------------------------------------------
HANDLERS = {
    ("0.6", 0): ["contact-submit", "school-demo-request", "newsletter-subscribe"],
    ("0.7", 0): ["register", "verify-email", "verify-phone", "login", "logout", "two-factor", "forgot-password",
                 "reset-password", "parent-consent", "add-child", "child-login", "class-login", "trust-device", "social-complete",
                 "device-revoke", "social-unlink", "login-phone", "class-learner-add"],
    ("0.8", 0): ["switch-role", "account-profile-save", "account-password-change", "account-2fa-setup", "account-notifications-save",
                 "account-export-request", "account-delete-request", "session-revoke"],
    ("0.9", 0): ["checkout-create", "subscription-change", "subscription-cancel", "invoice-download"],
    ("0.10", 0): ["admin-user-update", "admin-org-verify", "admin-price-save", "admin-refund", "admin-feature-toggle",
                  "safeguarding-action", "support-reply"],
    ("1.1", 1): ["content-save-draft", "content-submit-review", "content-approve", "content-publish"],
    ("1.2", 1): ["studymate-lesson-complete", "studymate-practice-submit", "studymate-diagnostic-submit", "studymate-review-submit",
                 "studymate-roadmap-create"],
    ("1.3", 1): ["portfolio-visibility", "techkids-quiz-submit", "techkids-project-create", "techkids-project-update"],
    ("1.5", 1): ["parent-wellbeing-save", "parent-approval", "parent-consent-revoke", "report-share", "report-share-revoke"],
    ("1.7", 1): ["class-create", "join-code-create", "assignment-create", "roster-import"],
    ("2.1", 2): ["mock-schedule", "examprep-cbt-start", "examprep-cbt-save"],
    ("2.2", 2): ["chess-new", "chess-move", "chess-resign", "chess-puzzle-try", "qmaths-submit", "wordgrid-play"],
    ("2.4", 2): ["resource-assign", "resource-contribute", "lesson-plan-save", "report-comment-approve", "cpd-enrol", "cpd-quiz-submit",
                 "practicum-submit", "etutor-link", "etutor-offer", "etutor-student", "etutor-join", "etutor-subscribe", "etutor-lesson",
                 "etutor-lesson-join", "etutor-payouts-run"],
    ("2.5", 2): ["seats-assign", "school-quote-request"],
    ("2.7", 2): ["resource-purchase", "library-grant", "resource-item-save", "resource-item-review", "affiliate-partner-save", "affiliate-conversions-import"],
    ("3.1", 3): ["olympiad-register", "judge-mark", "appeal-submit"],
    ("3.4", 3): ["appraisal-cycle-create", "observation-save", "appraisal-sign-off", "appraisal-self-start", "appraisal-self-save",
                 "appraisal-manager-save", "appraisal-evidence-add", "appraisal-goal-add", "post-create", "mentorship-request",
                 "job-post-create", "job-apply"],
    ("4.x", 4): ["tutor-listing-save", "booking-create", "tutor-subject-save", "tutor-subject-review", "tutor-unit-complete", "royalties-run",
                 "tutor-session-schedule", "tutor-session-complete", "tutor-session-cancel", "tutor-session-rate"],
}
HANDLERS[("0.10", 0)].append("safety-report")
HANDLERS.setdefault(("1.4", 1), []).append("notification-read")
HANDLERS.setdefault(("2.6", 2), []).append("api-token-save")
HANDLERS.setdefault(("L.1", 0), []).extend(["admin-data-request", "admin-broadcast"])
HANDLERS[("2.4", 2)].append("admin-ednet-action")
HANDLERS[("1.1", 1)].extend(["author-catalog-save", "lab-check"])
HANDLERS[("2.2", 2)].append("tournament-sprint")
HANDLERS.setdefault(("3.3", 3), []).extend(["qcode-submit", "words-try", "qlang-submit"])
HANDLERS.setdefault(("2.3", 2), []).extend(["ai-helper", "parent-ai-helper"])
HANDLERS[("1.3", 1)].append("tk-lab-save")
HANDLERS.setdefault(("1.7", 1), []).extend(["school-staff", "school-invite-answer"])
HANDLERS[("2.4", 2)].extend(["educator-profile-save", "collection-save", "planner-save", "event-register"])
HANDLERS.setdefault(("2.5", 2), []).extend(["school-data", "finance-invoice"])
HANDLERS[("2.1", 2)].append("exam-manager-save")
HANDLERS.setdefault(("3.1", 3), []).append("olympiad-team")
HANDLERS[("3.1", 3)].extend(["olympiad-contest", "olympiad-daily"])
for (step, phase), names in HANDLERS.items():
    for n in names:
        add(f"public/handlers/{n}.php", "handler", phase, step, f"POST handler: {n.replace('-', ' ')}")

# --------------------------------------------------------------------------------------
# 3. JSON API (public/api/...)
# --------------------------------------------------------------------------------------
API = {
    ("0.7", 0): {"v1/auth": ["signup", "login", "logout", "otp-start", "otp-verify", "mfa-verify", "learner-pin-login",
                             "learner-class-login"],
                 "v1": ["me", "devices"], "v1/learners": ["profile", "curriculum", "consents", "pin", "wellbeing",
                                                           "exports", "erasure"],
                 "v1/orgs": ["learners", "members"], "v1/join-codes": ["redeem"]},
    ("0.9", 0): {"v1/catalog": ["plans", "courses"],
                 "v1/billing": ["checkout-sessions", "subscriptions", "invoices", "entitlements", "school-quotes"]},
    ("1.2", 1): {"v1/studymate": ["levels", "diagnostics", "roadmaps", "roadmap-steps", "lessons", "practice-sessions",
                                  "next-item", "answers", "hints", "mastery"]},
    ("1.3", 1): {"v1/techkids": ["courses", "enrollments", "exercises", "runs", "submissions", "projects",
                                 "project-board", "reviews", "portfolio"],
                 "v1/public": ["portfolio"]},
    ("1.4", 1): {"v1": ["home", "progress", "rewards", "leaderboards", "notifications", "stream", "events"]},
    ("1.6", 1): {"v1/sync": ["batches"], "v1": ["content-packs"]},
    ("1.7", 1): {"v1/classes": ["index", "join-codes", "roster-imports", "assignments", "analytics"]},
    ("2.1", 2): {"v1/examprep": ["exams", "blueprints", "cbt-sessions", "cbt-start", "cbt-responses", "cbt-submit",
                                 "cbt-report", "remediate", "predictions", "essay-feedback"]},
    ("2.2", 2): {"v1/mindgames": ["titles", "matchmaking-tickets", "games", "game-ticket", "ratings", "puzzles",
                                  "tournaments"]},
    ("2.3", 2): {"v1/ai": ["tutor-conversations", "tutor-messages"], "v1/studymate": ["homework-scans"],
                 "v1/techkids": ["code-feedback"]},
    ("2.4", 2): {"v1/ednet": ["resources", "resource-assign", "collections", "lesson-plans", "ai-lesson-plan",
                              "ai-worksheet", "report-comments", "marking-assist", "planner", "growth", "courses",
                              "enrollments", "practicum", "cpd-log", "certification-exams", "credentials"],
                 "v1/public": ["credential-verify"]},
    ("2.5", 2): {"v1/school": ["seats", "invoices"]},
    ("2.6", 2): {"v1/auth": ["app-tokens"], "v1": ["webhook-subscriptions"]},
    ("2.7", 2): {"v1/resource-hub": ["items", "item", "library", "reading-progress", "affiliate-click", "licence-keys"]},
    ("0.10", 0): {"v1/safety": ["reports", "blocks"],
                  "../admin/api/v1": ["catalog", "refunds", "safety-cases"]},
    ("1.1", 1): {"../admin/api/v1": ["content"]},
    ("2.3+", 2): {"../admin/api/v1": ["ai"]},
    ("3.1", 3): {"v1/olympiad": ["contests", "daily-challenge", "registrations", "enter", "submissions", "leaderboard",
                                 "ratings", "certificates", "teams"],
                 "v1/public": ["certificate-verify"], "../admin/api/v1": ["olympiad"]},
    ("3.3", 3): {"v1/mindgames": ["quest-worlds", "quest-levels", "quest-solutions", "qlang-decks",
                                  "qlang-pronunciation"]},
    ("3.4", 3): {"v1/ednet": ["profile", "verifications", "communities", "posts", "mentorships", "events", "jobs",
                              "appraisal-frameworks", "appraisal-cycles", "appraisals", "observations", "evidence",
                              "evidence-summary", "sign-off", "appeals", "development-goals"]},
    ("3.5", 3): {"partner/v1": ["oauth-token", "oneroster", "results", "lti-launch", "webhook-endpoints"]},
    ("4.x", 4): {"v1/ednet": ["tutor-listing", "tutors", "bookings", "booking-ticket", "booking-reviews", "payouts"]},
}
for (step, phase), groups in API.items():
    step = step.rstrip("+")
    for group, names in groups.items():
        base = "public/admin/api/v1" if group.startswith("../admin") else f"public/api/{group}"
        for n in names:
            add(f"{base}/{n}.php", "api", phase, step, f"JSON endpoint: {group.split('/')[-1]}/{n}",
                spec="docs/API.md §8")

for prov, phase, step in [("paystack", 0, "0.9"), ("flutterwave", 2, "2.5"), ("stripe", 3, "3.5"),
                          ("whatsapp", 1, "1.5"), ("termii", 0, "0.7"), ("affiliate-postback", 2, "2.7")]:
    add(f"public/webhooks/{prov}.php", "webhook", phase, step, f"Inbound {prov} webhook (verify signature, store raw, process idempotently)",
        spec="docs/API.md §11")

# --------------------------------------------------------------------------------------
# 4. includes/ (all business logic and SQL)
# --------------------------------------------------------------------------------------
INCLUDES = [
    ("bootstrap.php", 0, "0.3", "Config, errors, request ID, security headers (CSP), Redis sessions, autoload"),
    ("db_functions.php", 0, "0.3", "PDO, transactions, UUIDv7, tenant_select()/tenant_update()"),
    ("security_functions.php", 0, "0.3", "e(), CSRF, require_post(), rate limits, signed links"),
    ("validate_functions.php", 0, "0.3", "Rules-array validation"),
    ("events_functions.php", 0, "0.3", "emit_event() to sys_outbox; listener registry"),
    ("audit_functions.php", 0, "0.3", "audit() append-only"),
    ("features_functions.php", 0, "0.3", "Feature switches, dependencies, early access"),
    ("i18n_functions.php", 0, "0.3", "t(), currency (₦), number and date formats"),
    ("view_functions.php", 0, "0.3", "view(), render(), url(), asset(), icon(), public_page(), auth_page()"), ("docs_functions.php", 0, "0.2", "Build maps in the spec docs: parse, check, count (a0_saas_dev.md §3.2 rule 6)"),
    ("api_functions.php", 0, "0.3", "api_auth(), api_rate_limit(), api_idempotency(), api_validate(), api_json(), problem+json"),
    ("auth_functions.php", 0, "0.7", "Registration, email verification, guardian consent, login, lockout, sessions, TOTP 2FA, password reset"),
    ("oauth_functions.php", 0, "0.7", "Google / Facebook / LinkedIn sign-in (OAuth 2.0 + PKCE, OIDC) and local devmock provider"),
    ("mail_functions.php", 0, "0.7", "Email without libraries: log driver (.eml files) and SMTP (STARTTLS, AUTH)"),
    ("dashboard_functions.php", 0, "0.8", "Role dashboards from config/dashboards.json: sidebar, access, placeholder pages"),
    ("authz_functions.php", 0, "0.7", "require_role(), can(): role, relationship, entitlement, consent"),
    ("org_functions.php", 0, "0.7", "Organisations, memberships, join codes, seats"),
    ("profile_functions.php", 0, "0.7", "Learner profile, curriculum profile, age band (5–7, 8–11, 12–14, 15–18)"),
    ("consent_functions.php", 0, "0.7", "Verifiable parental consent"),
    ("catalog_functions.php", 0, "0.9", "Products and price book (Pro/Elite/Genius, Family, Family Plus, Teacher Pro, School)"),
    ("billing_functions.php", 0, "0.9", "Checkout, prepaid terms, invoices, ledger, entitlements"),
    ("payments/paystack_functions.php", 0, "0.9", "Paystack adapter"),
    ("payments/flutterwave_functions.php", 2, "2.5", "Flutterwave adapter"),
    ("payments/stripe_functions.php", 3, "3.5", "Stripe adapter"),
    ("notify_functions.php", 1, "1.4", "In-app, email, SMS, WhatsApp, push; quiet hours; parent copies"),
    ("safeguarding_functions.php", 0, "0.10", "Reports, moderation queue, cases"),
    ("support_functions.php", 0, "0.10", "Tickets"),
    ("curriculum_functions.php", 1, "1.1", "Skill graph, frameworks, StudyMate levels"),
    ("content_functions.php", 1, "1.1", "Lessons, items, labs, review workflow, content packs"),
    ("studymate_functions.php", 1, "1.2", "Levels, diagnostics, roadmaps, BKT mastery, practice, SRS"),
    ("techkids_functions.php", 1, "1.3", "Courses, labs, projects, portfolio, tier checks"),
    ("gamification_functions.php", 1, "1.4", "XP/coin ledgers, streaks, badges, leagues"),
    ("progress_functions.php", 1, "1.4", "Learning events, home feed, reports"),
    ("parent_functions.php", 1, "1.5", "Parent dashboard data, weekly report"),
    ("sync_functions.php", 1, "1.6", "Offline batches, content packs"),
    ("classroom_functions.php", 1, "1.7", "Classes, assignments, gradebook"),
    ("examprep_functions.php", 2, "2.1", "Item bank, CBT state machine, mocks, predictions"),
    ("mindgames_functions.php", 2, "2.2", "Ratings (Glicko-2), games, puzzles, tournaments, matchmaking"),
    ("games/chess_functions.php", 2, "2.2", "Chess rules (server-authoritative)"),
    ("games/qmaths_functions.php", 2, "2.2", "Q-Maths Quest rules"),
    ("games/qcode_functions.php", 3, "3.3", "Q-Code interpreter for server replay"),
    ("games/wordtile_functions.php", 3, "3.3", "Word-tile rules, GADDAG, hidden tile bag, kid-safe lexicon"),
    ("games/qlang_functions.php", 3, "3.3", "Q-Lang decks and scoring"),
    ("ai_functions.php", 2, "2.3", "Calls to the internal self-hosted AI gateway only"),
    ("ednet_resources_functions.php", 2, "2.4", "Resource library, collections, assign to class"),
    ("ednet_workspace_functions.php", 2, "2.4", "Planner, lesson plans, report comments, marking assist, growth"),
    ("ednet_cpd_functions.php", 2, "2.4", "CPD courses, enrolments, CPD log"),
    ("ednet_credentials_functions.php", 2, "2.4", "Certification exams, signed verifiable credentials"),
    ("school_functions.php", 2, "2.5", "Seats, school billing, reports"),
    ("resourcehub_functions.php", 0, "0.6", "Resource Hub catalogue (public listing in 0.6; library, reader, purchases in 2.7)"),
    ("affiliate_functions.php", 2, "2.7", "Affiliate partners, adult-only click tracking, conversions, commissions"),
    ("site_functions.php", 0, "0.6", "Public-site helpers: page meta, module data, sitemap, contact/demo requests"),
    ("olympiad_functions.php", 3, "3.1", "Contests, registrations, submissions, results, integrity, certificates"),
    ("ednet_appraisal_functions.php", 3, "3.4", "Frameworks, cycles, observations, sign-off (no automated scoring)"),
    ("ednet_connect_functions.php", 3, "3.4", "Profiles, communities, mentoring, events, jobs"),
    ("partner_functions.php", 3, "3.5", "Partner tokens, OneRoster, LTI"),
    ("marketplace_functions.php", 4, "4.x", "Tutor marketplace: eligibility tiers, listings, matching, bookings, payouts, tutor subjects, royalties"),
]
for f, phase, step, desc in INCLUDES:
    add(f"includes/{f}", "include", phase, step, desc)

# --------------------------------------------------------------------------------------
# 5. Templates, assets, lang, config
# --------------------------------------------------------------------------------------
for t in ["header", "footer", "cookie-notice", "dashboard-layout", "dashboard-sidebar", "dashboard-topbar", "auth-layout"]:
    add(f"templates/{t}.php", "template", 0, "0.5", f"Layout: {t}")
for t, desc in [("child-secret", "PIN and picture-password inputs"), ("report", "Study / MindGames / Olympiad report"),
                ("report-controls", "Report picker"), ("appraisal-ratings", "Appraisal ratings grid"), ("appraisal-extras", "Appraisal evidence, goals, observations"),
                ("appraisal-compare", "Self vs appraiser averages"), ("certificates-list", "My certificates and CPD hours"),
                ("plan-gate", "Upgrade panel on learner pages that need a higher plan"), ("chess-board", "Chess board without JavaScript (links, buttons, spoken labels)"), ("lesson-plan-view", "Printable lesson plan"), ("earnings", "Tutor payouts table"),
                ("dashboard-placeholder", "Placeholder body for dashboard pages not built yet"),
                ("social-buttons", "Google / Facebook / LinkedIn sign-in buttons"),
                ("register-fields", "Registration fields shared by /register and /auth/social-complete")]:
    add(f"templates/partials/{t}.php", "template", 0, "0.7" if t != "dashboard-placeholder" else "0.8", f"Partial: {desc}")
for t in ["button", "card", "module-card", "price-card", "progress-ring", "badge", "tabs", "stepper", "table",
          "form-field", "modal", "toast", "empty-state", "alert", "pagination", "breadcrumbs", "band-theme",
          "course-card", "level-card"]:
    add(f"templates/partials/{t}.php", "template", 0, "0.5", f"Partial: {t}")
for t, step, phase in [("verify-email", "0.7", 0), ("password-reset", "0.7", 0), ("otp", "0.7", 0),
                       ("guardian-consent", "0.7", 0), ("account-exists", "0.7", 0), ("account-approved", "0.7", 0),
                       ("password-changed", "0.7", 0), ("child-locked", "0.7", 0), ("appraisal-opened", "3.4", 3),
                       ("appraisal-ready", "3.4", 3), ("appraisal-signed", "3.4", 3), ("tutoring-booked", "4.x", 4), ("receipt", "0.9", 0),
                       ("renewal-reminder", "0.9", 0), ("payment-failed", "0.9", 0), ("weekly-report", "1.5", 1),
                       ("assignment-new", "1.7", 1), ("certificate-issued", "2.4", 2), ("contest-result", "3.1", 3),
                       ("newsletter-confirm", "0.6", 0), ("school-invite", "1.7", 1), ("school-invoice", "2.5", 2)]:
    add(f"templates/emails/{t}.php", "template", phase, step, f"Email template: {t}")

for c in ["tokens", "base", "components", "bands", "dashboard", "marketing", "print"]:
    add(f"public/assets/css/{c}.css", "css", 0, "0.5", f"Stylesheet: {c}")
for j, phase, step, desc in [
    ("app", 0, "0.5", "Small progressive enhancements"), ("dashboard", 0, "0.8", "Dashboard sidebar, menus, role switcher"), ("api", 0, "0.5", "fetch helper with CSRF header"),
    ("forms", 0, "0.5", "Form helpers"), ("offline-sync", 1, "1.6", "IndexedDB answer queue + sync"),
    ("lesson-player", 1, "1.2", "Lesson player, read-aloud, 240p"), ("practice", 1, "1.2", "Practice autosave and hints"),
    ("blockly-loader", 1, "1.3", "Load Blockly"), ("pyodide-runner", 1, "1.3", "Run Python in a Web Worker"),
    ("sandbox-preview", 1, "1.3", "HTML/JS sandbox iframe"), ("kanban", 1, "1.3", "Project board drag and drop"),
    ("charts", 1, "1.5", "Progress charts"), ("cbt", 2, "2.1", "CBT timer, navigator, autosave"),
    ("realtime-client", 2, "2.2", "WebSocket client"), ("chess-board", 2, "2.2", "Chess board UI"),
    ("qmaths", 2, "2.2", "Q-Maths UI"), ("ai-stream", 2, "2.3", "SSE client for AI replies"),
    ("observation-offline", 3, "3.4", "Offline observation form"), ("qcode", 3, "3.3", "Q-Code level UI and interpreter"),
    ("words", 3, "3.3", "Word-tile game UI"), ("qlang", 3, "3.3", "Q-Lang UI"), ("contest", 3, "3.1", "Live contest UI")]:
    add(f"public/assets/js/{j}.js", "js", phase, step, desc)
add("public/assets/img/icons.svg", "text", 0, "0.8", "Line-icon sprite used by icon()")
for d in ["img", "fonts", "audio"]:
    add(f"public/assets/{d}/.gitkeep", "keep", 0, "0.5", f"{d} assets")

for loc in LOCALES:
    for ns in ["common", "auth", "dashboard", "learner", "parent", "teach", "school", "admin", "bands", "marketing", "legal", "help"]:
        add(f"lang/{loc}/{ns}.php", "lang", 0 if loc == "en" else 3, "0.3" if loc == "en" else "3.5",
            f"Translations ({loc}) — {ns}", locale=loc)

for c, desc in [("app", "App name, URLs, environment"), ("database", "MariaDB primary/replica"), ("redis", "Redis"),
                ("roles", "Roles and permissions"), ("payments", "Paystack, Flutterwave, Stripe keys (env only)"),
                ("mail", "Email transport"), ("messaging", "SMS (Termii) and WhatsApp"), ("features", "Default feature switches"),
                ("ai", "Internal self-hosted AI gateway endpoint only — no third-party AI APIs"),
                ("storage", "Object storage buckets"), ("bands", "Age bands 5–7, 8–11, 12–14, 15–18"),
                ("security", "CSP, session, rate limits"), ("auth", "Sign-in rules, token lifetimes, OAuth providers")]:
    add(f"config/{c}.php", "config", 0, "0.2", desc)
for ns in ["child", "report", "appraisal", "cpd", "billing", "market", "classroom", "tutoring", "examprep", "mindgames", "safety", "support"]:
    add(f"lang/en/{ns}.php", "lang", 0, "0.3", f"Translations (en) — {ns}", locale="en")
add("config/dashboards.json", "json", 0, "0.8", "Roles → sidebar groups → dashboard pages (single source of truth)")

# --------------------------------------------------------------------------------------
# 6. Database: migrations and seeds
# --------------------------------------------------------------------------------------
MIGRATIONS = [
    ("0.4", 0, ["sys_migrations", "sys_outbox", "sys_inbox_dedup", "sys_idempotency_keys", "sys_feature_switches",
                "sys_jobs_failed", "aud_audit_log"]),
    ("0.4", 0, ["acc_users", "acc_credentials", "acc_oauth_identities", "acc_learner_logins", "acc_devices",
                "acc_otp_challenges", "acc_mfa_factors"]),
    ("0.4", 0, ["org_organizations", "org_memberships", "org_invitations", "org_join_codes", "org_seat_allocations",
                "prf_learner_profiles", "prf_curriculum_profiles", "prf_guardian_links", "prf_accessibility_settings",
                "prf_wellbeing_settings"]),
    ("0.4", 0, ["cns_policy_versions", "cns_consents", "cns_consent_events"]),
    ("0.9", 0, ["cat_regions", "cat_products", "cat_prices", "cat_tax_rates", "cat_promotions", "bil_customers",
                "bil_subscriptions", "bil_subscription_items", "bil_invoices", "bil_invoice_lines", "bil_payments",
                "bil_refunds", "bil_provider_events", "bil_ledger_entries", "bil_entitlements"]),
    ("0.10", 0, ["sg_reports", "sg_cases", "sg_case_actions", "sg_blocks", "sg_moderation_queue", "sup_tickets",
                 "sup_ticket_messages"]),
    ("1.1", 1, ["cur_frameworks", "cur_levels", "cur_subjects", "cur_skills", "cur_skill_prerequisites",
                "cur_skill_framework_map", "cur_exam_specs", "cnt_lessons", "cnt_lesson_versions", "cnt_items",
                "cnt_item_versions", "cnt_item_skills", "cnt_item_exam_tags", "cnt_labs", "cnt_media_assets",
                "cnt_content_packs"]),
    ("1.2", 1, ["sm_roadmaps", "sm_roadmap_steps", "sm_mastery_states", "sm_practice_sessions", "sm_attempts",
                "sm_srs_cards"]),
    ("1.3", 1, ["tk_courses", "tk_course_modules", "tk_enrollments", "tk_exercises", "tk_lab_runs", "tk_projects",
                "tk_project_tasks", "tk_submissions", "tk_reviews", "tk_portfolio_items", "tk_certificates"]),
    ("1.4", 1, ["gm_xp_ledger", "gm_coin_ledger", "gm_streaks", "gm_badges", "gm_learner_badges", "gm_leagues",
                "gm_league_members", "gm_rules", "ntf_templates", "ntf_preferences", "ntf_deliveries",
                "an_learning_events", "an_daily_learner_activity", "an_item_stats"]),
    ("1.7", 1, ["cls_classes", "cls_class_members", "cls_assignments", "cls_assignment_results"]),
    ("2.1", 2, ["ep_exams", "ep_mock_blueprints", "ep_cbt_sessions", "ep_cbt_responses", "ep_score_predictions"]),
    ("2.2", 2, ["mg_ratings", "mg_games", "mg_game_participants", "mg_puzzles", "mg_puzzle_attempts", "mg_tournaments",
                "mg_tournament_pairings"]),
    ("2.3", 2, ["ai_conversations", "ai_messages", "ai_usage", "ai_feedback", "ai_safety_events"]),
    ("2.4", 2, ["en_educator_profiles", "en_resources", "en_collections", "en_lesson_plans", "en_report_comments",
                "en_cpd_courses", "en_cpd_enrollments", "en_cpd_log", "en_credential_definitions", "en_credentials",
                "en_time_saved_log"]),
    ("2.6", 2, ["acc_api_tokens", "sys_webhook_subscriptions", "sys_webhook_deliveries"]),
    ("3.1", 3, ["ol_seasons", "ol_contests", "ol_contest_problems", "ol_registrations", "ol_submissions", "ol_results",
                "ol_teams", "ol_integrity_flags", "ol_judges", "ol_marks", "ol_appeals", "ol_sponsors"]),
    ("3.3", 3, ["mg_quest_worlds", "mg_quest_levels", "mg_quest_progress", "mg_word_lists"]),
    ("3.4", 3, ["en_appraisal_frameworks", "en_appraisal_cycles", "en_appraisals", "en_observations",
                "en_appraisal_evidence", "en_development_goals", "en_communities", "en_posts", "en_mentorships",
                "en_events", "en_job_posts", "en_applications"]),
    ("4.x", 4, ["en_tutors", "en_bookings", "en_payouts"]),
    ("2.7", 2, ["rs_categories", "rs_items", "rs_affiliate_partners", "rs_affiliate_clicks", "rs_affiliate_conversions",
                "rs_library_items", "rs_licence_keys", "rs_reading_progress"]),
]
_n = 0
for step, phase, tables in MIGRATIONS:
    for t in tables:
        _n += 1
        add(f"database/migrations/{_n:03d}_create_{t}.sql", "migration", phase, step, f"Create table {t}", table=t)
for f, desc in [("171_create_acc_staff_roles", "Staff roles: admin, game/exam manager, author, safeguarding, support, finance, ML"),
                ("172_create_acc_email_tokens", "Single-use hashed email tokens: verify, reset, guardian consent"),
                ("173_alter_acc_users_status", "Account status lifecycle + birth month/year + terms accepted"),
                ("174_alter_acc_oauth_identities_provider", "Social providers: Google, Facebook, LinkedIn (+ devmock)"),
                ("175_alter_cns_consents_method", "Consent method guardian_email_link"),
                ("176_alter_prf_learner_profiles_user", "Link a learner profile to a learner's own account"),
                ("177_alter_acc_users_guardian_email", "Pending guardian email for students 13–17"),
                ("178_enable_auth_registration", "Data: switch on sign-up and sign-in (step 0.7 shipped)"),
                ("179_create_rpt_share_links", "Read-only report share links (hashed token, expiry, revoke)"),
                ("180_alter_cns_consents_method_guardian_account", "Consent method guardian_account (guardian adds a child)"),
                ("181_alter_ol_results_award", "Widen ol_results.award"),
                ("182_alter_bil_checkout", "Checkout details on invoices, lines and entitlements"),
                ("183_create_en_tutor_subjects", "StudyMate subjects by top-appraised tutors"),
                ("184_create_en_royalty_lines", "Monthly tutor-subject royalties"),
                ("185_create_sm_topic_progress", "StudyMate progress per topic (lesson read, best score, mastered)"),
                ("186_create_en_tutor_sessions", "Scheduled live tutoring sessions"),
                ("187_create_mg_game_states", "Live position of games against the computer"),
                ("188_alter_acc_users_sessions_deletion", "Sign out everywhere; account deletion requests"),
                ("189_alter_bil_subscriptions_reminders", "Renewal reminders sent per plan period"),
                ("190_create_ntf_broadcasts", "Staff announcements to an audience"),
                ("191_alter_rs_items_author", "Author of IQSkool-owned Resource Hub items"),
                ("192_create_mg_tournament_entries", "Tournament entries (score and time)"),
                ("193_create_mg_word_finds", "Words found on daily word-tile boards"),
                ("194_alter_ol_registrations_times", "When a learner started and finished a contest"),
                ("195_create_mkt_newsletter_subscribers", "Newsletter sign-ups with double opt-in"),
                ("196_create_en_cpd_practicums", "What an educator did when trying a CPD module's activity"),
                ("197_create_en_event_registrations", "Educator places at EdNet events (attendance counts as CPD)"),
                ("198_create_en_planner_entries", "Teacher weekly planner slots"),
                ("199_alter_en_resources_body", "Text of teacher-contributed resources"),
                ("200_alter_bil_invoice_lines_seat", "School seat lines on invoices"),
                ("201_alter_ol_written_and_slug", "Olympiad written answers and public event slugs"),
                ("202_create_ep_scheduled_mocks", "National and class mock windows"),
                ("203_create_en_etutor_links", "eTutor registration links educators share"),
                ("204_create_en_etutor_referrals", "Which educator's link brought an account"),
                ("205_create_en_etutor_students", "Learners who joined an educator through a link"),
                ("206_create_en_etutor_offers", "Direct eTutoring classes: monthly price for a set number of live lessons"),
                ("207_create_en_etutor_subscriptions", "Prepaid places in direct eTutoring classes"),
                ("208_create_en_etutor_lessons", "Live classroom lessons of eTutoring classes"),
                ("209_create_en_etutor_attendance", "Attendance in live eTutoring lessons"),
                ("210_alter_bil_invoice_lines_etutoring", "eTutoring invoice lines"),
                ("211_alter_en_payouts_etutor", "eTutor class and referral payouts"),
                ("212_create_mg_wordgrid_games", "Word Grid games (practice and the weekly Cup board)"),
                ("213_create_mg_wordgrid_moves", "Word Grid moves"),
                ("214_create_mg_cup_results", "Weekly Cup final places and awards"),
                ("215_alter_sm_roadmaps_stage", "Class group of a StudyMate roadmap (Elementary gap checks)")]:
    add(f"database/migrations/{f}.sql", "migration", 0, "0.7", desc, table=f.split("_", 2)[2])
for step, phase, tables in [("2.3", 2, ["rag_chunks", "rag_prompt_templates", "rag_eval_runs"])]:
    for i, t in enumerate(tables, 1):
        add(f"database/migrations_ai/{i:03d}_create_{t}.sql", "migration", phase, step,
            f"Create table {t} in the iqskool_ai database (VECTOR)", table=t)
for f, desc in [("schema.sql", "Generated full schema"), ("install.sql", "Generated install script"),
                ("upgrade.sql", "Generated upgrade script")]:
    add(f"database/{f}", "sqlgen", 0, "0.4", desc)
for f, phase, step, desc in [
    ("regions", 0, "0.4", "Price-book regions (NG first)"),
    ("frameworks", 0, "0.4", "Curriculum frameworks (NG-NERDC first, then UK, GH, KE, US)"),
    ("policy_versions", 0, "0.4", "Privacy/terms/consent policy versions"),
    ("price_book", 0, "0.9", "Products and NGN prices"), ("feature_switches", 0, "0.4", "Default feature switches"),
    ("studymate_levels", 1, "1.1", "StudyMate levels and subjects"), ("tk_courses", 1, "1.3", "TechKids courses"),
    ("badges", 1, "1.4", "Badge definitions"), ("notification_templates", 1, "1.4", "Notification templates"),
    ("exams", 2, "2.1", "ExamPrep exams"), ("chess_puzzles", 2, "2.2", "Chess puzzles (mate in one)"),
    ("ednet_cpd_courses", 2, "2.4", "EdNet CPD courses"), ("credential_definitions", 2, "2.4", "EdNet credentials"),
    ("resource_categories", 0, "0.6", "Resource Hub categories"),
    ("appraisal_frameworks", 3, "3.4", "IQSkool Educator Standards (6 domains, 18 indicators, 4 levels)"),
    ("ednet_communities", 2, "2.4", "EdNet communities by subject and region")]:
    add(f"database/seeds/reference/{f}.sql", "seed", phase, step, desc, seed=f)
add("database/seeds/demo/billing_samples.sql", "seed", 0, "0.9", "Demo plans, invoice, tutor network appraisal, tutor listing and subject", seed="billing_samples")
add("database/seeds/demo/ednet_events.sql", "seed", 2, "2.4", "Demo EdNet events, mentor profile and job post (never in production)", seed="ednet_events")
add("database/seeds/demo/paystack_demo_families.sql", "seed", 0, "0.9", "Demo: two Free-plan families for trying a Paystack payment (never in production)", seed="paystack_demo_families")
add("database/seeds/demo/etutor_samples.sql", "seed", 2, "2.4", "Demo eTutor link and open direct eTutoring class (never in production)", seed="etutor_samples")
add("database/seeds/demo/activity_samples.sql", "seed", 1, "1.5", "Demo learning, MindGames and Olympiad activity for reports", seed="activity_samples")
for f in ["users_per_role", "household_two_children", "school_two_classes", "school_two_classes_assignments", "studymate_sample", "techkids_sample", "techkids_projects", "resource_hub_samples", "resource_hub_library"]:
    add(f"database/seeds/demo/{f}.sql", "seed", 0 if f.startswith(("users", "household", "school")) else 1,
        "0.4" if f.startswith(("users", "household", "school")) else "1.1", f"Demo data: {f.replace('_', ' ')} (never in production)",
        seed=f)

# --------------------------------------------------------------------------------------
# 7. Content placeholders (data the content team fills)
# --------------------------------------------------------------------------------------
for slug, title, lo, hi, tier in TECHKIDS_COURSES:
    phase, step = (1, "1.3") if tier == "pro" else (3, "3.2")
    add(f"content/techkids/{slug}/README.md", "content", phase, step, f"TechKids course: {title}",
        course=(slug, title, lo, hi, tier))
for slug, title, classes, ages, subjects in STUDYMATE_LEVELS:
    add(f"content/studymate/{slug}/README.md", "content", 1, "1.1", f"StudyMate level: {title} ({classes}, ages {ages})",
        level=(slug, title, classes, ages, subjects))
    for s in subjects:
        add(f"content/studymate/{slug}/{s}/README.md", "content", 1 if slug in ("elementary", "middle-school") else 2,
            "1.1" if slug in ("elementary", "middle-school") else "2.1",
            f"StudyMate {title} subject: {s.replace('-', ' ').title()}", subject=(slug, title, s))
for slug, title, level in EXAMS:
    add(f"content/examprep/{slug}/README.md", "content", 2, "2.1", f"ExamPrep exam: {title} (StudyMate level: {level})",
        exam=(slug, title, level))
for slug, title, phase in MINDGAMES:
    add(f"content/mindgames/{slug}/README.md", "content", phase, "2.2" if phase == 2 else "3.3", f"MindGames content: {title}")
add("content/olympiad/README.md", "content", 3, "3.1", "Olympiad seasons, problem sets and rules")
for c in EDNET_CPD_COURSES:
    add(f"content/ednet/cpd/{c}/README.md", "content", 2, "2.4", f"EdNet CPD course: {c.replace('-', ' ').title()}")
for _cj in sorted((ROOT / "content/ednet/cpd").glob("*/course.json")):
    add(_cj.relative_to(ROOT).as_posix(), "text", 2, "2.4", "EdNet course content (lessons, quizzes)")
    if _cj.parent.name not in EDNET_CPD_COURSES:
        add(f"content/ednet/cpd/{_cj.parent.name}/README.md", "content", 2, "2.4", f"EdNet course: {_cj.parent.name.replace('-', ' ').title()}")
add("content/ednet/resources/README.md", "content", 2, "2.4", "EdNet resource library structure")
for f, d in [("README", "Resource Hub catalogue policy"), ("ebooks/README", "IQSkool eBooks and eWorkbooks plan"),
             ("software/README", "Software and ed-tools (own and affiliate)"), ("affiliates/README", "Affiliate partner programme")]:
    add(f"content/resource-hub/{f}.md", "content", 2, "2.7", d)
for f, d in [("ebooks/sample-times-tables-adventure", "Sample eBook: Times Tables Adventure"), ("eworkbooks/sample-jss1-maths-workbook", "Sample eWorkbook: JSS 1 Mathematics")]:
    add(f"content/resource-hub/{f}/book.json", "content", 2, "2.7", d)
add("content/curriculum/skill-graph/README.md", "content", 1, "1.1", "Unified skill graph and framework mappings")
for _sj in sorted((ROOT / "content/studymate").glob("*/*/subject.json")):
    add(_sj.relative_to(ROOT).as_posix(), "content", 1, "1.1", f"StudyMate subject: {_sj.parent.parent.name} / {_sj.parent.name.replace('-', ' ')}")
for _tj in sorted((ROOT / "content/techkids").glob("*/course.json")):
    add(_tj.relative_to(ROOT).as_posix(), "content", 1, "1.3", f"TechKids course: {_tj.parent.name.replace('-', ' ')}")

# Files built after the first plan (kept here so the plan stays complete; docs/ideal-file-set.md lists any that are not)
for path, kind, phase, step, desc in [
    ("database/seeds/demo/tutoring_samples.sql", "seed", 4, "4.x", "Demo tutoring bookings, sessions and reviews"),
    ("includes/tutoring_functions.php", "include", 4, "4.x", "Live tutoring sessions: schedule, complete, cancel, rate"),
    ("public/errors/_error.php", "template", 0, "0.5", "Shared error page layout (403, 404, 419, 500, 503)"),
    ("public/legal/_legal.php", "template", 0, "0.6", "Shared legal page layout"),
    ("public/studymate/_level.php", "template", 0, "0.6", "Shared StudyMate level page"),
    ("scripts/a11y-check.js", "script", 0, "0.5", "Accessibility check (axe-core in Playwright): roles, phone width, dark mode"),
    ("scripts/dev/sms-last.php", "script", 0, "0.7", "Show the newest SMS from the local log driver"),
    ("scripts/ideal-file-set.php", "script", 0, "0.2", "Generate the ideal file set (every planned file and its status)"),
    ("templates/partials/ednet-hub.php", "template", 0, "0.6", "EdNet hub body: role tabs with hero, what you get and the school demo form"),
    ("templates/partials/checklist.php", "template", 0, "0.6", "Tick list"),
    ("templates/partials/cta.php", "template", 0, "0.6", "Call to action band"),
    ("templates/partials/faq.php", "template", 0, "0.6", "Questions and answers"),
    ("templates/partials/feature-grid.php", "template", 0, "0.6", "Feature grid"),
    ("templates/partials/field.php", "template", 0, "0.5", "Form field with label, hint and error"),
    ("templates/partials/nav-links.php", "template", 0, "0.6", "Navigation links"),
    ("templates/partials/plan-includes.php", "template", 0, "0.9", "What a plan includes"),
    ("templates/partials/resource-card.php", "template", 0, "0.6", "Resource Hub item card"),
    ("templates/partials/section-head.php", "template", 0, "0.6", "Section heading with lead"),
    ("templates/partials/steps.php", "template", 0, "0.6", "Numbered steps"),
    ("templates/sections/module-landing.php", "template", 0, "0.6", "Module landing page layout"),
    ("tests/Unit/DocsBuildMapTest.php", "test", 0, "0.2", "Build maps in the spec docs match the code"),
    ("tests/Unit/DocsConsistencyTest.php", "test", 0, "0.2", "Docs match the price book, course counts and the header rule"),
    ("tests/Unit/TutoringFunctionsTest.php", "test", 4, "4.x", "Unit tests for tutoring sessions"),
    ("includes/account_functions.php", "include", 0, "0.8", "Account pages: profile, password, 2FA, notifications, sign-ins, export, deletion"),
    ("tests/Unit/AccountFunctionsTest.php", "test", 0, "0.8", "Unit tests for account functions"),
    ("lang/en/account.php", "lang", 0, "0.8", "Translations (en) — account"),
    ("includes/admin_functions.php", "include", 0, "0.10", "Admin and finance consoles: overview, users and staff roles, price book, feature switches, audit"),
    ("tests/Unit/AdminFunctionsTest.php", "test", 0, "0.10", "Unit tests for admin functions"),
    ("templates/partials/report-concern.php", "template", 0, "0.10", "Report a concern form (children and adults) → safety queue"),
    ("templates/partials/sg-queue.php", "template", 0, "0.10", "Safeguarding queue with response-time timers"),
    ("templates/partials/school-invitations.php", "template", 1, "1.7", "Staff invitations for the signed-in adult, with accept and decline"),
    ("templates/partials/mock-schedule-form.php", "template", 2, "2.1", "Schedule a national or class mock"),
    ("templates/partials/mock-results.php", "template", 2, "2.1", "Results of a scheduled mock: scores and readiness spread"),
    ("templates/partials/leaderboard.php", "template", 3, "3.1", "Public leaderboard table (first names only)"),
    ("tests/Support/PageClient.php", "test", 0, "0.6", "Renders a real page in a separate PHP process for feature tests"),
    ("tests/Support/PageTestCase.php", "test", 0, "0.6", "Base class for page feature tests: shared layout, CSP and form checks"),
    ("tests/E2E/helpers.js", "test", 0, "0.2", "Shared helpers for the Playwright journeys (sign-in, mail links, test set-up)"),
    ("playwright.config.js", "config", 0, "0.2", "Playwright configuration for the browser journeys (desktop and phone)"),
    ("scripts/broadcasts-send.php", "script", 0, "L.1", "Send scheduled broadcasts (every 5 minutes)"),
    ("templates/partials/content-review.php", "template", 1, "1.1", "Review actions for studio lessons, questions and labs"),
    ("templates/partials/lab.php", "template", 1, "1.1", "Interactive lab drawn on the server (works without JavaScript)"),
    ("lang/en/author.php", "lang", 1, "1.1", "Translations (en) — authoring studio"),
    ("lang/en/labs.php", "lang", 1, "1.2", "Translations (en) — labs"),
    ("lang/en/play.php", "lang", 2, "2.2", "Translations (en) — leagues, tournaments, Q-Code, word tiles, Q-Lang"),
    ("content/mindgames/qcode/levels.json", "content", 3, "3.3", "Q-Code Quest worlds and levels (each replayed by tests)"),
    ("content/mindgames/qlang/decks.json", "content", 3, "3.3", "Q-Lang starter decks (yo/ig/ha awaiting native-speaker review)"),
    ("content/mindgames/words/words-en.txt", "content", 3, "3.3", "Word-tile list: common, child-safe English words"),
    ("public/learn/techkids/lab-preview.php", "page", 1, "1.3", "Code-lab preview: the learner's page with no scripts (sandboxed frame)"),
    ("database/seeds/reference/labs.sql", "seed", 1, "1.2", "Starter labs, one set per StudyMate level"),
    ("database/seeds/reference/academy_classes.sql", "seed", 1, "1.7", "IQSkool Academy: default classes per plan tier and level, taught by the lead tutor"),
    ("database/seeds/demo/olympiad_contests.sql", "seed", 3, "3.1", "Demo: contests open now for 8–11 and 12–14 (never in production)"),
    ("lang/en/techkids.php", "lang", 1, "1.3", "Translations (en) — TechKids code lab"),
    ("lang/en/ai.php", "lang", 2, "2.3", "Translations (en) — study helper"),
    ("lang/en/olympiad.php", "lang", 3, "3.1", "Translations (en) — Olympiad for learners"),
    ("includes/games/wordgrid_functions.php", "include", 2, "2.2", "Word Grid: IQSkool's own word board game (rules, scoring, practice and Cup boards)"),
    ("tests/Unit/WordgridFunctionsTest.php", "test", 2, "2.2", "Unit tests for the Word Grid rules"),
    ("includes/etutor_functions.php", "include", 2, "2.4", "eTutor: registration links, students, direct eTutoring classes, live classroom, referral and class payouts"),
    ("lang/en/etutor.php", "lang", 2, "2.4", "Translations (en) — eTutor"),
    ("public/etutor/join.php", "page", 2, "2.4", "Join an educator through their eTutor link: sign up or sign in, choose the learner, go to the plan or class checkout"),
    ("templates/partials/etutor-learner.php", "template", 2, "2.4", "One learner's eTutoring: educators, classes, this month's lessons, join a live lesson, open classes"),
    ("scripts/etutor-payouts.php", "script", 2, "2.4", "Monthly eTutor class payouts for lessons delivered (cron on the 1st)"),
    ("tests/Unit/EtutorFunctionsTest.php", "test", 2, "2.4", "Unit tests for eTutor: codes, months, link checks"),
]:
    add(path, kind, phase, step, desc)

# --------------------------------------------------------------------------------------
# 8. Services, AI gateway, scripts, tests, infra, docs, root files
# --------------------------------------------------------------------------------------
for f, phase, step, desc in [
    ("services/realtime/server.php", 2, "2.2", "PHP Workerman WebSocket server entry point"),
    ("services/realtime/rooms/chess_room.php", 2, "2.2", "Chess room"),
    ("services/realtime/rooms/qmaths_duel_room.php", 2, "2.2", "Q-Maths duel room"),
    ("services/realtime/rooms/words_room.php", 3, "3.3", "Word-tile game room"),
    ("services/realtime/rooms/contest_room.php", 3, "3.1", "Live contest room"),
    ("services/workers/outbox_relay.php", 0, "0.3", "Outbox relay: events → listeners"),
    ("services/workers/notifications_sender.php", 0, "0.9", "Email/SMS/WhatsApp sender with retries"),
    ("services/workers/grading_worker.php", 1, "1.3", "Grading jobs"),
    ("services/workers/ai_batch_worker.php", 2, "2.3", "Nightly AI batch jobs"),
    ("services/code-runner/worker.php", 3, "3.2", "Code runner worker (isolate sandboxes, no network)"),
    ("services/code-runner/sandbox/README.md", 3, "3.2", "Sandbox images and limits"),
    ("services/supervisor/iqskool.conf", 0, "0.2", "Supervisor programs: workers, realtime"),
]:
    add(f, "service" if f.endswith(".php") else ("doc" if f.endswith(".md") else "text"), phase, step, desc)

add("ai-gateway/public/index.php", "service", 2, "2.3", "AI gateway entry (private network only)")
for f, desc in [("guard_functions.php", "Input/output safety guards"), ("rag_functions.php", "Retrieval from MariaDB VECTOR"),
                ("router_functions.php", "Route feature → self-hosted model deployment"),
                ("metering_functions.php", "Quotas and ai_usage"), ("prompt_functions.php", "Render versioned prompt templates")]:
    add(f"ai-gateway/includes/{f}", "include", 2, "2.3", desc)
for p in AI_PROMPTS:
    add(f"ai-gateway/prompts/{p}.txt", "prompt", 2, "2.3" if not p.startswith("ednet.appraisal") else "3.4",
        f"Prompt template {p} (text in docs/PROMPT_LOG.md Part B)", prompt=p)
for m in ["tutor-llm", "fast-llm", "code-llm", "embeddings", "safety-classifier", "speech-to-text", "text-to-speech", "vision-ocr"]:
    add(f"ai-gateway/serving/{m}.yaml", "yaml", 2, "2.3", f"vLLM / model-server config: {m} (open-weight, licence in register)")
add("ai-gateway/serving/licence-register.md", "doc", 2, "2.3", "Model licence register (commercial use only)")
for e in ["tutor-math", "tutor-eng", "answer-leak", "safety-core", "hint-quality", "code-feedback", "african-languages"]:
    add(f"ai-gateway/evals/{e}/README.md", "doc", 2, "2.3", f"Eval set: {e}")
add("ai-gateway/finetune/README.md", "doc", 2, "2.3", "LoRA / DPO fine-tuning pipeline (no learner data by default)")

for f, phase, step, desc in [
    ("db-migrate.php", 0, "0.4", "Apply migrations, record checksums, regenerate schema/install/upgrade SQL"),
    ("db-reset.php", 0, "0.4", "Local only: drop and re-create an empty database (fix for a damaged XAMPP database)"),
    ("db-seed.php", 0, "0.4", "Load reference (and demo) seeds"),
    ("check-architecture.php", 0, "0.3", "CI: SQL only in includes/, table prefixes, tenant helper"),
    ("docs-drift.php", 0, "0.3", "CI: generated docs up to date"),
    ("docs-pages.php", 0, "0.6", "Generate docs/page-features.md from page headers"),
    ("db-docs.php", 0, "0.4", "Generate the data dictionary"), ("functionality-summary.php", 0, "0.2", "Generate the functionality summary (content, pages, spec coverage)"), ("content-tracker.php", 1, "1.1", "Generate the content tracker (every module's titles and completeness)"),
    ("docs-workflow.php", 1, "1.1", "Generate workflow diagrams and sitemap"),
    ("reconcile-payments.php", 0, "0.9", "Daily payment reconciliation"),
    ("renewals.php", 0, "0.9", "Renewal reminders before each term ends"),
    ("partition-maintenance.php", 1, "1.2", "Add next month's partitions; archive old"),
    ("weekly-parent-report.php", 1, "1.5", "Weekly parent report"),
    ("build-content-packs.php", 1, "1.6", "Build signed offline content packs"),
    ("analytics-nightly.php", 1, "1.4", "Analytics summaries and item stats"),
    ("leaderboard-snapshot.php", 2, "2.2", "Snapshot Redis leaderboards"),
    ("credential-expiry.php", 2, "2.4", "Credential expiry reminders"),
    ("webhooks-deliver.php", 2, "2.6", "Queue and send signed outbound webhooks"),
    ("prompt-feedback-sync.py", 0, "0.1", "Rebuild docs/prompt-feedback.md (every reply, word for word) from a session transcript"),
    ("retention-cleanup.php", 0, "0.4", "Retention and anonymisation"),
]:
    add(f"scripts/{f}", "script", phase, step, desc)
add("scripts/backup.sh", "shell", 0, "0.2", "Nightly mariabackup + off-site copy")
add("scripts/sql_functions.php", "script", 0, "0.4", "SQL helpers shared by db-migrate.php and db-seed.php")
add("scripts/dev-router.php", "script", 0, "0.2", "Router for the PHP built-in server (no-Docker local option)")
add("scripts/smoke-test.php", "script", 0, "0.6", "Requests every public URL and checks status and title")
add("Makefile", "text", 0, "0.2", "Shortcuts: up, down, migrate, seed, smoke, lint")
add("scripts/md-to-docx.js", "js", 3, "3.6", "Build Word versions of business docs")
add("scripts/royalties-run.php", "script", 4, "4.x", "Monthly tutor-subject royalties (cron on the 1st)")
add("scripts/oauth-check.php", "script", 0, "0.7", "Check social sign-in config, redirect URI and provider discovery documents")
add("scripts/create-user.php", "script", 0, "0.7", "Create invited accounts (staff, judges, sponsors, authors) from the CLI")
add("scripts/dev/totp.php", "script", 0, "0.7", "LOCAL ONLY: enrol/print TOTP codes for demo staff accounts")
add("scripts/dev/mail-last.php", "script", 0, "0.7", "LOCAL ONLY: print the newest email written by the log mail driver")
add("scripts/dev/setup-env.php", "script", 0, "0.2", "composer setup: create .env with a random APP_KEY")
add("scripts/auth-smoke.php", "script", 0, "0.7", "End-to-end sign-in test (sign-up, verify, consent, 2FA, reset, roles, social)")
add("scripts/dev/generators/comparison/model.py", "text", 0, "0.1", "Planning model behind docs/bipnov-vs-iqskool.md")
for g in ["cpd/c1", "cpd/c2", "cpd/c3", "cpd/build"]:
    add(f"scripts/dev/generators/{g}.py", "text", 2, "2.4", f"Course content generator (reference only): {g}")
for g in ["build_dashboards_json", "gen_migrations", "gen_seeds", "content_gen", "content_tk", "gen_pages"]:
    add(f"scripts/dev/generators/{g}.py", "text", 0, "0.1", f"One-off generator (reference only): {g}")
add("scripts/dev/generators/README.md", "doc", 0, "0.1", "What each one-off generator produced; do not re-run")
add("storage/mail/.gitkeep", "keep", 0, "0.7", "storage/mail (log mail driver output, git-ignored)")

# Tests: one unit test per includes file, one feature test per page, one per API group
def class_name(path: str, suffix: str) -> str:
    # Folder boundaries become "_" so /parent-consent and /parent/consent stay distinct.
    segments = [seg for seg in path.split("/") if seg]
    name = "_".join("".join(p[:1].upper() + p[1:] for p in re.split(r"[^A-Za-z0-9]+", seg) if p) for seg in segments)
    if not name or name[0].isdigit():
        name = "Page" + name
    return name + suffix


for f, phase, step, _ in INCLUDES:
    cls = class_name(Path(f).stem.replace("_functions", ""), "FunctionsTest")
    add(f"tests/Unit/{cls}.php", "test", phase, step, f"Unit tests for includes/{f}", cls=cls, suite="Unit")
for e in [e for e in ENTRIES if e.kind == "page" and e.path.endswith(".php") and e.meta.get("url") not in DASHBOARD_URLS]:
    rel = e.path[len("public/"):-len(".php")]
    cls = class_name("Home" if rel == "index" else rel, "PageTest")
    add(f"tests/Feature/Pages/{cls}.php", "test", e.phase, e.step, f"Feature test for {e.meta.get('url', rel)}",
        cls=cls, suite="Feature\\Pages")
_api_groups = sorted({(e.path.rsplit("/", 1)[0], e.phase, e.step) for e in ENTRIES if e.kind == "api"})
_seen = set()
for grp, phase, step in _api_groups:
    cls = class_name(grp.replace("public/", ""), "ApiTest")
    if cls in _seen:
        continue
    _seen.add(cls)
    add(f"tests/Feature/Api/{cls}.php", "test", phase, step, f"Feature tests for {grp}/*", cls=cls, suite="Feature\\Api")
for j, phase, step in [("signup-consent-pay", 0, "0.9"), ("studymate-practice", 1, "1.2"), ("techkids-lab", 1, "1.3"),
                       ("offline-sync", 1, "1.6"), ("cbt-mock", 2, "2.1"), ("chess-game", 2, "2.2"),
                       ("ednet-lesson-plan", 2, "2.4"), ("olympiad-contest", 3, "3.1"), ("page-scripts", 3, "3.3"),
                       ("etutor-class", 2, "2.4")]:
    add(f"tests/E2E/{j}.spec.js", "js", phase, step, f"Playwright journey: {j}")
add("tests/Feature/DashboardPagesTest.php", "include", 0, "0.8",
    "Data-driven test for every dashboard page in config/dashboards.json (replaces one placeholder test per page)")
add("tests/Feature/BillingRulesTest.php", "include", 0, "0.9", "Term pricing, month arithmetic, webhook signatures, tier thresholds")
add("tests/Feature/OauthIdTokenTest.php", "include", 0, "0.7", "OIDC ID-token verification (signature, issuer, audience, nonce, expiry)")
add("tests/Feature/CoursesAndCredentialsTest.php", "include", 2, "2.4", "Course content structure and signed certificate checks")
add("tests/Feature/AuthFlowTest.php", "include", 0, "0.7", "Register → verify → login → 2FA → consent → reset flows")
add("tests/fixtures/.gitkeep", "keep", 0, "0.3", "Test fixtures")
add("tests/bootstrap.php", "include", 0, "0.2", "PHPUnit bootstrap")

for f, kind, phase, step, desc in [
    ("infra/compose.yml", "yaml", 0, "0.2", "Local stack: Nginx, PHP-FPM 8.3, MariaDB 11.8, Redis 7, Mailpit"),
    ("infra/compose.ci.yml", "yaml", 0, "0.2", "CI stack for E2E"),
    ("infra/docker/php/Dockerfile", "docker", 0, "0.2", "PHP-FPM 8.3 image (pdo_mysql, redis, sodium, intl, opcache)"),
    ("infra/docker/php/php.ini", "text", 0, "0.2", "PHP settings for the image (UTC, limits, sessions, OPcache)"),
    ("infra/docker/nginx/default.conf", "text", 0, "0.2", "Nginx: clean URLs rewritten to PHP-FPM, partials denied, security headers"),
    ("infra/terraform/main.tf", "text", 0, "0.2", "Cloud resources (Terraform)"),
    ("infra/terraform/README.md", "doc", 0, "0.2", "Terraform layout"),
    ("infra/ansible/site.yml", "yaml", 0, "0.2", "Server configuration (Ansible)"),
    ("infra/ansible/roles/README.md", "doc", 0, "0.2", "Roles: php, nginx, mariadb, redis, supervisor, gpu"),
    ("infra/monitoring/README.md", "doc", 3, "3.6", "Dashboards and alerts"),
    ("infra/load-tests/README.md", "doc", 1, "L.1", "Load-test plans (exam season, contests)"),
    ("infra/github/ci.yml.template", "yaml", 0, "0.2", "CI workflow template (copy to .github/workflows/ci.yml when tests exist)"),
    ("infra/android-twa/README.md", "doc", 1, "1.6", "Trusted Web Activity wrapper"),
]:
    add(f, kind, phase, step, desc)

# Docs from the development guide (docs/a0_saas_dev.md §3.1) that don't exist yet (existing ones are kept)
for f, phase, step, desc in [
    ("product-brief.md", 0, "0.1", "Product brief (D02)"), ("system-design.md", 0, "0.1", "System design (D04)"),
    ("roles.md", 0, "0.1", "Roles and permissions matrix (D06)"), ("value-pathways.md", 0, "0.1", "Value pathways (D07)"),
    ("brand-and-design-system.md", 0, "0.5", "Brand and design system (D08)"), ("content-guide.md", 1, "1.1", "Content guide (D09)"),
    ("safeguarding-and-child-safety.md", 0, "0.1", "Safeguarding and child safety (D10)"),
    ("build-guide.md", 0, "0.1", "Build guide and conventions (D11)"), ("auth-guide.md", 0, "0.7", "Auth guide (D13)"),
    ("workflows.md", 0, "0.6", "Workflows and sitemap (D14)"), ("page-features.md", 0, "0.6", "Generated by scripts/docs-pages.php (D15)"),
    ("api-guide.md", 2, "2.6", "API developer guide (D18)"), ("ai-integration.md", 2, "2.3", "Self-hosted AI integration (D19)"),
    ("tdd-guide.md", 0, "0.3", "TDD recipes (D20)"), ("qa-guide.md", 1, "L.1", "QA guide (D20)"),
    ("accessibility.md", 0, "0.5", "Accessibility (D21)"), ("security.md", 0, "0.10", "Security (D21)"),
    ("deployment.md", 0, "0.2", "Deployment (D22)"), ("hosting-guide.md", 0, "0.2", "Single-server and cPanel hosting (D22; merged 2026-11-19)"),
    ("devops-guide.md", 0, "0.2", "DevOps guide and roadmap (D23; merged 2026-11-19)"),
    ("user-guide.md", 1, "1.4", "User guide per role (D24)"), ("launch-checklist.md", 1, "L.1", "Launch checklist (D25)"),
    ("remaining-work.md", 1, "L.1", "Remaining work (D25)"), ("progress-tracking.md", 0, "0.1", "Index of the docs that track development progress"), ("progress.md", 0, "0.1", "Modules, content coverage and full-content targets in brief"), ("business-plan.md", 0, "0.1", "Business plan (D26)"),
    ("ceo-roadmap.md", 3, "3.6", "CEO roadmap (D27)"), ("saas-review.md", 3, "3.6", "SaaS review and project rating (D28; merged 2026-11-19)"),
    ("prompt-feedback.md", 0, "0.1", "Final replies per prompt (D29)"),
    ("changelog.md", 0, "0.1", "Changelog (D30)"), ("release-management.md", 3, "3.6", "Release management (P15)"),
    ("observability.md", 3, "3.6", "Observability (P16)"), ("runbooks/README.md", 3, "3.6", "Runbooks index (P16)"),
    ("runbooks/high-5xx.md", 3, "3.6", "Runbook: high 5xx (P16)"), ("runbooks/slow-pages.md", 3, "3.6", "Runbook: slow pages (P16)"), ("runbooks/payment-success-low.md", 3, "3.6", "Runbook: payment success low (P16)"), ("runbooks/webhook-backlog.md", 3, "3.6", "Runbook: webhook backlog (P16)"), ("runbooks/queue-backlog.md", 3, "3.6", "Runbook: queue backlog (P16)"), ("runbooks/db-replication-lag.md", 3, "3.6", "Runbook: db replication lag (P16)"), ("runbooks/db-primary-down.md", 3, "3.6", "Runbook: db primary down (P16)"), ("runbooks/redis-down.md", 3, "3.6", "Runbook: redis down (P16)"), ("runbooks/realtime-overload.md", 3, "3.6", "Runbook: realtime overload (P16)"), ("runbooks/ai-saturation.md", 3, "3.6", "Runbook: ai saturation (P16)"), ("runbooks/ai-safety-spike.md", 3, "3.6", "Runbook: ai safety spike (P16)"), ("runbooks/code-runner-abuse.md", 3, "3.6", "Runbook: code runner abuse (P16)"), ("runbooks/safeguarding-sla-breach.md", 3, "3.6", "Runbook: safeguarding sla breach (P16)"), ("runbooks/data-breach.md", 3, "3.6", "Runbook: data breach (P16)"), ("runbooks/backup-failed.md", 3, "3.6", "Runbook: backup failed (P16)"), ("runbooks/restore-backup.md", 3, "3.6", "Runbook: restore backup (P16)"), ("runbooks/rotate-secrets.md", 3, "3.6", "Runbook: rotate secrets (P16)"), ("runbooks/add-app-server.md", 3, "3.6", "Runbook: add app server (P16)"), ("runbooks/add-gpu-server.md", 3, "3.6", "Runbook: add gpu server (P16)"), ("runbooks/open-partitions.md", 3, "3.6", "Runbook: open partitions (P16)"), ("runbooks/exam-season.md", 3, "3.6", "Runbook: exam season (P16)"), ("runbooks/dr-drill.md", 3, "3.6", "Runbook: dr drill (P16)"), ("runbooks/block-ip-range.md", 3, "3.6", "Runbook: block ip range (P16)"),
    ("privacy-engineering.md", 3, "3.6", "Privacy engineering (P17)"), ("billing.md", 0, "0.9", "Billing (P18)"),
    ("tracking-plan.md", 1, "1.4", "Tracking plan (P19)"), ("integrations.md", 3, "3.5", "Integrations (P20)"),
    ("localisation.md", 0, "0.3", "Localisation"), ("local-setup.md", 0, "0.2", "Local setup and how to test"),
    ("resource-hub.md", 2, "2.7", "Resource Hub module and affiliate policy"),
    ("efficiency-and-qa.md", 0, "0.8", "Duplicates and overlaps to merge or rework; QA checks"),
    ("bipnov-vs-iqskool.md", 0, "0.1", "Bipnov vs IQSkool: stack, 3-year cost and revenue, value and impact, complementary features"), ("cost-and-capacity.md", 3, "3.6", "Cost and capacity (P20)"),
    ("events/README.md", 0, "0.3", "Domain event payloads"), ("business/README.md", 0, "0.1", "Business docs (BZ prompts)"),
    ("decisions/ADR-000-template.md", 0, "0.1", "ADR template"), ("decisions/ADR-001-php-mariadb.md", 0, "0.1", "ADR-001"),
    ("decisions/ADR-002-payments.md", 0, "0.1", "ADR-002"), ("decisions/ADR-003-self-hosted-ai.md", 0, "0.1", "ADR-003"),
]:
    add(f"docs/{f}", "doc", phase, step, desc)
add("docs/openapi.yaml", "yaml", 2, "2.6", "OpenAPI 3.1 contract")

for f, kind, desc in [(".gitignore", "gitignore", "Git ignore rules"), (".editorconfig", "editorconfig", "Editor settings"),
                      (".env.example", "env", "Environment variables (no secrets)"), ("composer.json", "composer", "PHP dependencies (no framework)"),
                      ("package.json", "npmpkg", "Dev tools only (Playwright, Lighthouse CI)"),
                      ("phpunit.xml.dist", "phpunit", "PHPUnit configuration"), ("phpstan.neon", "neon", "PHPStan configuration"),
                      (".php-cs-fixer.dist.php", "include", "Code style configuration")]:
    add(f, kind, 0, "0.2", desc)
for d in ["storage/logs", "storage/cache", "storage/uploads", "legacy"]:
    add(f"{d}/.gitkeep", "keep", 0, "0.1", d)
add("legacy/README.md", "doc", 0, "0.1", "Legacy pages (index_ok2.php, nav.php) move here in step 0.1")

# --------------------------------------------------------------------------------------
# Placeholder renderers
# --------------------------------------------------------------------------------------
def header_lines(e: Entry) -> list[str]:
    title = STEPS.get(e.step, ("", ""))[0]
    lines = [f"IQSkool — {e.desc}", "", f"File:    {e.path}"]
    if "url" in e.meta:
        lines.append(f"URL:     {e.meta['url']}")
    if "roles" in e.meta:
        lines.append(f"Roles:   {e.meta['roles']}")
    lines += [f"Phase:   {e.phase} · Step {e.step} {title} (docs/a0_dev.md)"]
    if "spec" in e.meta:
        lines.append(f"Spec:    {e.meta['spec']}")
    lines += ["", "STATUS:  PLACEHOLDER — generated by scaffold.py. Replace {{PLACEHOLDER}} markers with real content."]
    return lines


def todo_for(e: Entry) -> list[str]:
    k = e.kind
    if k == "page":
        return ["{{AUTH}} require bootstrap; require_role(...) / can(...) for the roles above",
                "{{DATA}} load data only through includes/*_functions.php (no SQL here)",
                "{{VIEW}} render with templates/ + partials/; escape every value with e()",
                "{{FORMS}} every form posts to public/handlers/* with a CSRF token",
                "{{STATES}} empty, error and loading states; band-specific UI where learners see it",
                "{{TESTS}} matching tests/Feature/Pages/*Test.php; accessibility and 360 px checks"]
    if k == "handler":
        return ["{{POST_ONLY}} require_post(); verify CSRF", "{{AUTHZ}} check role, relationship, entitlement, consent",
                "{{VALIDATE}} validate input with validate_functions.php",
                "{{ACTION}} call the feature function inside db_tx(); emit events; audit if sensitive",
                "{{REDIRECT}} flash message + redirect (post/redirect/get)"]
    if k == "api":
        return ["{{PIPELINE}} api_auth(); api_rate_limit(); api_idempotency() for writes; api_validate()",
                "{{AUTHZ}} role, relationship, entitlement and consent checks (docs/API.md §4)",
                "{{ACTION}} call includes/*_functions.php; shape output with api_* helpers (never raw rows)",
                "{{RESPONSE}} api_json() or problem+json errors; document in docs/openapi.yaml"]
    if k == "webhook":
        return ["{{VERIFY}} verify provider signature on the raw body", "{{STORE}} insert into bil_provider_events (unique)",
                "{{ACK}} respond 200 fast", "{{PROCESS}} queue idempotent processing; verify with provider API"]
    if k == "include":
        return ["{{FUNCTIONS}} declare the functions this feature needs (see Spec and docs/a0_dev.md)",
                "{{SQL}} all SQL with ? placeholders; tenant tables through tenant_select()/tenant_update()",
                "{{EVENTS}} emit_event() for state changes other modules need",
                "{{TESTS}} matching tests/Unit/*Test.php"]
    if k == "service":
        return ["{{RUNTIME}} long-running PHP CLI process (Supervisor)", "{{LOGIC}} delegate to includes/*_functions.php",
                "{{HEALTH}} heartbeat, graceful shutdown, structured logs"]
    if k == "script":
        return ["{{CLI}} php scripts/... usage, options, exit codes", "{{LOGIC}} call includes/*_functions.php",
                "{{SCHEDULE}} record schedule in docs/deployment.md"]
    if k == "template":
        return ["{{MARKUP}} semantic HTML using design-system classes", "{{ESCAPE}} escape every variable with e()",
                "{{NO_INLINE}} no inline scripts or styles (strict CSP)"]
    return ["{{CONTENT}} fill in"]


def php_comment(e: Entry, extra: list[str] | None = None) -> str:
    body = header_lines(e) + ["", "TODO:"] + [f" - {t}" for t in todo_for(e)] + (extra or [])
    return "/**\n" + "\n".join((" * " + l).rstrip() for l in body) + "\n */\n"


def render(e: Entry) -> str:
    k, ext = e.kind, Path(e.path).suffix
    if k == "keep":
        return ""
    if k == "page" and ext == ".php" and e.meta.get("url") in DASHBOARD_URLS:
        depth = e.path.count("/")
        root = "__DIR__ . '" + "/.." * depth + "/includes/bootstrap.php'"
        return ("<?php\n/**\n" + "\n".join((" * " + l).rstrip() for l in header_lines(e)[:-1]) + "\n"
                " * STATUS:  DASHBOARD PLACEHOLDER — generated by scaffold.py from config/dashboards.json.\n"
                " *          Sign-in, role check, sidebar and a placeholder panel (purpose + planned features) already work.\n"
                " *          To build the page: pass a body callback, e.g. dashboard_page('" + e.meta["url"] + "', function (array $user): void { ... });\n"
                " */\ndeclare(strict_types=1);\n\n"
                f"require {root};\n\n"
                f"dashboard_page('{e.meta['url']}');\n")
    if k in ("page",) and ext == ".php":
        url = e.meta.get("url", "")
        return ("<?php\n" + php_comment(e) + "declare(strict_types=1);\n\n"
                "// {{PLACEHOLDER}} remove these two lines when the page is implemented\n"
                "http_response_code(501);\n"
                f"echo 'IQSkool: {url} is not built yet (step {e.step}).';\n")
    if k in ("handler", "api", "webhook", "service") and ext == ".php":
        return ("<?php\n" + php_comment(e) + "declare(strict_types=1);\n\n"
                "// {{PLACEHOLDER}} not implemented\nhttp_response_code(501);\n")
    if k in ("include", "script", "template") and ext == ".php":
        return "<?php\n" + php_comment(e) + "declare(strict_types=1);\n\n// {{PLACEHOLDER}}\n"
    if k == "config":
        return ("<?php\n" + php_comment(e) + "declare(strict_types=1);\n\n"
                "// {{PLACEHOLDER}} read values from environment variables; never commit secrets\nreturn [];\n")
    if k == "lang":
        return ("<?php\n" + php_comment(e) + "declare(strict_types=1);\n\n"
                f"// {{{{PLACEHOLDER}}}} '{e.meta['locale']}' translation keys => strings\nreturn [];\n")
    if k == "test":
        ns = "IQSkool\\Tests\\" + e.meta["suite"]
        return ("<?php\n" + php_comment(e) + "declare(strict_types=1);\n\n"
                f"namespace {ns};\n\nuse PHPUnit\\Framework\\TestCase;\n\n"
                f"final class {e.meta['cls']} extends TestCase\n{{\n"
                "    public function test_placeholder(): void\n    {\n"
                f"        $this->markTestIncomplete('{{{{PLACEHOLDER}}}} write tests for step {e.step}');\n"
                "    }\n}\n")
    if k == "migration":
        t = e.meta["table"]
        return ("\n".join("-- " + l if l else "--" for l in header_lines(e)) + "\n--\n"
                f"-- Table design: docs/DATABASE.md (search for {t}).\n"
                "-- Rules: InnoDB, utf8mb4, UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,\n"
                "--        org_id on tenant tables. Never edit this file after it has been applied.\n\n"
                f"-- {{{{PLACEHOLDER}}}} CREATE TABLE {t} ( ... );\n")
    if k == "seed":
        extra = ""
        if e.meta["seed"] == "price_book":
            extra = ("-- Reference prices (kobo): plan.pro 450000/month · plan.elite 650000 · plan.genius 900000\n"
                     "-- 6 months discount_bps 1000 · 12 months discount_bps 2000\n"
                     "-- bulk.family (2 children) 750000/month · bulk.family_plus (3–5 children) 1250000/month\n"
                     "-- bulk.teacher_pro 500000/month · seat.school 350000 per learner per year\n")
        elif e.meta["seed"] == "tk_courses":
            extra = "".join(f"-- course: {s} | {t} | ages {lo}–{hi} | tier {tier} (proposed)\n"
                            for s, t, lo, hi, tier in TECHKIDS_COURSES)
        elif e.meta["seed"] == "studymate_levels":
            extra = "".join(f"-- level: {s} | {t} | {c} | ages {a} | subjects: {', '.join(sub)}\n"
                            for s, t, c, a, sub in STUDYMATE_LEVELS)
        elif e.meta["seed"] == "exams":
            extra = "".join(f"-- exam: {s} | {t} | level {lvl}\n" for s, t, lvl in EXAMS)
        return ("\n".join("-- " + l if l else "--" for l in header_lines(e)) + "\n--\n" + extra +
                "\n-- {{PLACEHOLDER}} INSERT statements\n")
    if k == "sqlgen":
        return "-- IQSkool — " + e.desc + "\n-- GENERATED by scripts/db-migrate.php. Do not edit by hand.\n-- {{PLACEHOLDER}}\n"
    if k == "content":
        return render_content(e)
    if k == "doc" or ext == ".md":
        return (f"# {e.desc}\n\n> Owner: {{{{OWNER}}}} · Last reviewed: {{{{DATE}}}} · Status: Placeholder\n"
                f"> Purpose: {{{{ONE_SENTENCE_PURPOSE}}}}\n> Built in: phase {e.phase}, step {e.step} "
                f"({STEPS.get(e.step, ('', ''))[0]}) — see [a0_dev.md](/docs/a0_dev.md)\n\n"
                "<!-- Generated by scaffold.py. Replace the placeholders below. -->\n\n"
                "## {{SECTION_1}}\n\n{{CONTENT}}\n")
    if k == "prompt":
        return (f"# IQSkool prompt template: {e.meta['prompt']}\n# Version: {{{{VERSION}}}}\n"
                "# Source text: docs/PROMPT_LOG.md Part B. Changes go through OPERATIONS.md P6 (eval gate).\n"
                "# Runs only on self-hosted models via the AI gateway.\n\n{{PROMPT_TEXT}}\n")
    if k in ("yaml", "text", "shell", "docker", "neon", "env", "gitignore", "editorconfig") or ext in (".yml", ".yaml", ".conf", ".tf", ".sh"):
        if k == "gitignore":
            return "# IQSkool\n/vendor/\n/node_modules/\n/.env\n/storage/logs/*\n/storage/cache/*\n/storage/uploads/*\n!/storage/**/.gitkeep\n"
        if k == "editorconfig":
            return "root = true\n\n[*]\ncharset = utf-8\nend_of_line = lf\nindent_style = space\nindent_size = 4\ninsert_final_newline = true\n"
        if k == "env":
            return ("# IQSkool environment variables — placeholders only, never real secrets\nAPP_ENV={{ENV}}\nAPP_URL={{URL}}\n"
                    "DB_HOST={{DB_HOST}}\nDB_NAME=iqskool\nDB_USER={{DB_USER}}\nDB_PASS={{DB_PASS}}\nREDIS_URL={{REDIS_URL}}\n"
                    "PAYSTACK_SECRET={{PAYSTACK_SECRET}}\nAI_GATEWAY_URL={{INTERNAL_AI_GATEWAY_URL}}\n")
        prefix = "#" if ext != ".shx" else "#"
        body = "\n".join(f"{prefix} {l}".rstrip() for l in header_lines(e))
        start = "#!/usr/bin/env bash\n" if k == "shell" else ""
        return start + body + f"\n{prefix}\n{prefix} {{{{PLACEHOLDER}}}}\n"
    if ext == ".css":
        return "/*\n" + "\n".join(" * " + l for l in header_lines(e)) + "\n */\n\n/* {{PLACEHOLDER}} */\n"
    if ext == ".js":
        return "/*\n" + "\n".join(" * " + l for l in header_lines(e)) + "\n */\n\n// {{PLACEHOLDER}}\n"
    if k == "composer":
        return json.dumps({"name": "iqskool/iqskool", "description": "IQSkool — PLACEHOLDER (plain PHP, no framework)",
                           "type": "project", "license": "proprietary", "require": {"php": "^8.3"},
                           "require-dev": {}, "autoload-dev": {"psr-4": {"IQSkool\\Tests\\": "tests/"}}}, indent=2) + "\n"
    if k == "npmpkg":
        return json.dumps({"name": "iqskool-dev-tools", "private": True,
                           "description": "PLACEHOLDER — dev tools only (Playwright, Lighthouse CI)", "devDependencies": {}},
                          indent=2) + "\n"
    if k == "json":
        return json.dumps({"name": "IQSkool", "short_name": "IQSkool", "start_url": "/learn",
                           "display": "standalone", "description": "PLACEHOLDER", "icons": []}, indent=2) + "\n"
    if k == "phpunit":
        return ('<?xml version="1.0" encoding="UTF-8"?>\n<!-- IQSkool PHPUnit config — PLACEHOLDER -->\n'
                '<phpunit bootstrap="tests/bootstrap.php" colors="true">\n  <testsuites>\n'
                '    <testsuite name="Unit"><directory>tests/Unit</directory></testsuite>\n'
                '    <testsuite name="Feature"><directory>tests/Feature</directory></testsuite>\n'
                '  </testsuites>\n</phpunit>\n')
    return f"{{{{PLACEHOLDER}}}} {e.desc}\n"


def render_content(e: Entry) -> str:
    head = (f"# {e.desc}\n\n> Owner: Curriculum / content team · Status: Placeholder · Built in step {e.step} "
            f"(see [a0_dev.md](/docs/a0_dev.md))\n> Content follows OPERATIONS.md P5 (review, licence, localisation).\n\n")
    if "course" in e.meta:
        s, t, lo, hi, tier = e.meta["course"]
        return head + (f"| Field | Value |\n|---|---|\n| Slug | `{s}` |\n| Ages | {lo}–{hi} |\n"
                       f"| Tier | {tier.title()} (included in the {tier.title()} plan; proposed) |\n"
                       "| Duration | {{WEEKS}} weeks |\n| Runtime | {{BLOCKLY/PYODIDE/SANDBOX/RUNNER}} |\n\n"
                       "## Learning outcomes\n\n{{OUTCOMES}}\n\n## Modules\n\n1. {{MODULE_1}}\n2. {{MODULE_2}}\n\n"
                       "## Projects (Kanban milestones)\n\n{{PROJECTS}}\n\n## Assessment and badge\n\n{{ASSESSMENT}}\n\n"
                       "## Safety notes\n\n{{SAFETY_NOTES}}\n")
    if "level" in e.meta:
        s, t, c, a, subs = e.meta["level"]
        return head + (f"| Field | Value |\n|---|---|\n| Classes | {c} |\n| Ages | {a} |\n"
                       f"| Subjects | {', '.join(x.replace('-', ' ') for x in subs)} |\n"
                       "| Frameworks | NG-NERDC first; {{OTHER_FRAMEWORKS}} |\n"
                       "| Linked exams | " + ", ".join(x[1] for x in EXAMS if x[2] == s) + " |\n\n"
                       "## Level design\n\n{{ROADMAP_RULES}}\n")
    if "subject" in e.meta:
        s, t, subj = e.meta["subject"]
        return head + ("## Topics and skills\n\n{{TOPICS_WITH_SKILL_CODES}}\n\n## Lessons\n\n{{LESSON_LIST}}\n\n"
                       "## Practice items\n\n{{ITEM_TARGET_COUNT}} items · sources and licences: {{SOURCES}}\n\n"
                       "## Labs\n\n{{LABS}}\n")
    if "exam" in e.meta:
        s, t, lvl = e.meta["exam"]
        return head + (f"| Field | Value |\n|---|---|\n| Exam | {t} |\n| StudyMate level | {lvl} |\n"
                       "| Format | {{FORMAT}} |\n| Subjects | {{SUBJECTS}} |\n\n"
                       "## Mock blueprints\n\n{{BLUEPRINTS}}\n\n## Item sources and licences\n\n{{LICENCES}}\n")
    return head + "{{CONTENT}}\n"


# --------------------------------------------------------------------------------------
# Generated docs
# --------------------------------------------------------------------------------------
GEN_NOTE = "<!-- GENERATED by scaffold.py — do not edit by hand. Run: python3 scaffold.py -->\n\n"


def gen_file_structure() -> str:
    out = ["# File structure", "", GEN_NOTE.strip(), "",
           f"{len(ENTRIES)} planned files. Phases: 0 Foundation · 1 MVP · 2 Exams/games/AI/EdNet v1 · 3 Olympiad/quests/EdNet v2 · 4 Ecosystem.", ""]
    for phase in range(5):
        items = sorted([e for e in ENTRIES if e.phase == phase], key=lambda e: e.path)
        out += [f"## Phase {phase} ({len(items)} files)", "", "```text"]
        for e in items:
            out.append(f"{e.path:<70} {e.desc}")
        out += ["```", ""]
    return "\n".join(out)


def gen_dev_stages() -> str:
    out = ["# Dev stages", "", GEN_NOTE.strip(), "", "Files per step of [a0_dev.md](./a0_dev.md), with each step's Done-when check.", ""]
    order = list(STEPS.keys())
    for step in order:
        items = [e for e in ENTRIES if e.step == step]
        if not items:
            continue
        title, done = STEPS[step]
        out += [f"## Step {step} — {title}", "", f"**Done when:** {done}", "", f"{len(items)} files:", ""]
        out += [f"- `{e.path}` — {e.desc}" for e in sorted(items, key=lambda e: e.path)]
        out.append("")
    return "\n".join(out)


def gen_dashboards(backend: bool) -> str:
    rows = ["id,url,file,roles,phase,step,status,purpose"]
    pages = [e for e in ENTRIES if e.kind == "page" and "url" in e.meta]
    i = 0
    for e in sorted(pages, key=lambda e: (e.phase, e.step, e.path)):
        public = e.meta.get("roles") == "public"
        if backend == public:
            continue
        i += 1
        purpose = e.desc.replace('"', "'")
        rows.append(f'{"B" if backend else "F"}{i:03d},{e.meta["url"]},{e.path},"{e.meta["roles"]}",{e.phase},{e.step},placeholder,"{purpose}"')
    return "\n".join(rows) + "\n"


def gen_file_plan() -> str:
    """Machine-readable plan for scripts/ideal-file-set.php: path, kind, phase, step, purpose (tab-separated)."""
    rows = ["path\tkind\tphase\tstep\tpurpose"]
    for e in sorted(ENTRIES, key=lambda e: e.path):
        rows.append("\t".join([e.path, e.kind, str(e.phase), e.step, e.desc.replace("\t", " ").replace("\n", " ")]))
    return "\n".join(rows) + "\n"


GENERATED = {
    "docs/file-plan.tsv": gen_file_plan,
    "docs/file-structure.md": gen_file_structure,
    "docs/dev-stages.md": gen_dev_stages,
    "docs/dashboards.csv": lambda: gen_dashboards(False),
    "docs/dashboards-backend.csv": lambda: gen_dashboards(True),
}

# --------------------------------------------------------------------------------------
# CLI
# --------------------------------------------------------------------------------------
def main() -> int:
    ap = argparse.ArgumentParser(description="IQSkool scaffold")
    ap.add_argument("--dry-run", action="store_true")
    ap.add_argument("--check", action="store_true")
    ap.add_argument("--list", action="store_true")
    ap.add_argument("--phase", type=int, default=4)
    ap.add_argument("--refresh-placeholders", action="store_true",
                    help="regenerate dashboard pages that are still untouched scaffold placeholders")
    ap.add_argument("--orphans", action="store_true",
                    help="list untouched placeholder files that are no longer in the plan (safe to delete)")
    args = ap.parse_args()

    paths = [e.path for e in ENTRIES]
    dupes = {p for p in paths if paths.count(p) > 1}
    if dupes:
        print("Duplicate planned paths:", *sorted(dupes), sep="\n  ")
        return 2

    selected = [e for e in ENTRIES if e.phase <= args.phase]
    marker = "STATUS:  PLACEHOLDER — generated by scaffold.py"
    if args.orphans:
        planned = {e.path for e in ENTRIES}
        for base in ["public", "tests/Feature/Pages", "templates"]:
            for f in sorted((ROOT / base).rglob("*.php")):
                rel = f.relative_to(ROOT).as_posix()
                txt = f.read_text(encoding="utf-8", errors="ignore")
                if rel not in planned and (marker in txt or "STATUS:  DASHBOARD PLACEHOLDER" in txt):
                    print(rel)
        return 0
    if args.refresh_placeholders:
        n = 0
        for e in selected:
            target = ROOT / e.path
            if (e.kind == "page" and e.meta.get("url") in DASHBOARD_URLS and target.exists()
                    and marker in target.read_text(encoding="utf-8") and "http_response_code(501)" in target.read_text(encoding="utf-8")):
                target.write_text(render(e), encoding="utf-8")
                n += 1
        print(f"Refreshed {n} placeholder dashboard pages.")
    if args.list:
        for e in sorted(selected, key=lambda e: e.path):
            print(f"{e.phase}  {e.step:<5} {e.path}")
        return 0
    if args.check:
        missing = [e.path for e in selected if not (ROOT / e.path).exists()]
        for m in missing:
            print("missing:", m)
        print(f"{len(selected) - len(missing)}/{len(selected)} planned files present")
        return 1 if missing else 0

    created = skipped = 0
    for e in selected:
        target = ROOT / e.path
        if target.exists():
            skipped += 1
            continue
        created += 1
        if args.dry_run:
            print("create", e.path)
            continue
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_text(render(e), encoding="utf-8")

    for path, fn in GENERATED.items():
        if args.dry_run:
            print("generate", path)
            continue
        (ROOT / path).parent.mkdir(parents=True, exist_ok=True)
        (ROOT / path).write_text(fn(), encoding="utf-8")

    by_kind: dict[str, int] = {}
    for e in selected:
        by_kind[e.kind] = by_kind.get(e.kind, 0) + 1
    print(f"{'Would create' if args.dry_run else 'Created'} {created} files, kept {skipped} existing, "
          f"{'would regenerate' if args.dry_run else 'regenerated'} {len(GENERATED)} generated docs.")
    print("Planned by kind: " + ", ".join(f"{k} {v}" for k, v in sorted(by_kind.items())))
    return 0


if __name__ == "__main__":
    sys.exit(main())
