#!/usr/bin/env python3
"""One-off builder for config/dashboards.json (kept for reference; edit the JSON directly from now on).

Item tuple: (path, label, icon, step, summary, [features], {options})
options: hidden (detail page, not in the sidebar), adult (adults only).
"""
import json
from pathlib import Path

def I(path, label, icon, step, summary, features, **opt):
    d = {"path": path, "label": label, "icon": icon, "step": step, "summary": summary, "features": features}
    d.update(opt)
    return d

ROLES = {}

ROLES["learner"] = {"label": "Learner", "home": "/learn", "accent": "pink", "groups": [
  {"label": "Overview", "items": [
    I("/learn", "Home", "home", "0.8", "Today's plan, continue where you left off, streak and goals", ["Today's plan from every module", "Continue learning card", "Streak, XP and weekly goal", "Announcements from teachers"]),
    I("/learn/assignments", "Assignments", "clipboard", "1.4", "Work set by your teachers across all modules", ["Due soon and overdue", "Open, submit and see feedback", "Filter by subject or class"]),
    I("/learn/rewards", "Rewards", "gift", "1.4", "XP, coins, badges and leagues", ["Badge cabinet", "Coin wallet (no real money)", "League position"]),
  ]},
  {"label": "Learn", "items": [
    I("/learn/studymate", "StudyMate", "book", "1.2", "My subjects by level and progress", ["Subjects for my level", "Mastery per topic", "Next best step"]),
    I("/learn/studymate/subject", "Subject", "book", "1.2", "Subject page: topics, mastery, next step", ["Topic list with mastery", "Start lesson or practice"], hidden=True),
    I("/learn/studymate/diagnostic", "Placement test", "target", "1.2", "Adaptive placement test", ["Adaptive questions", "Starting level per subject"], hidden=True),
    I("/learn/studymate/roadmap", "My roadmap", "map", "1.2", "Personal learning roadmap", ["Weekly plan", "Gaps from mocks added automatically"]),
    I("/learn/studymate/lesson", "Lesson", "play", "1.2", "Lesson player with 240p option and read-aloud", ["Video or text lesson", "Low-data mode", "Read aloud"], hidden=True),
    I("/learn/studymate/practice", "Practice", "edit", "1.2", "Adaptive practice with hint ladder", ["Adaptive item selection", "Hint ladder", "Worked solutions"]),
    I("/learn/studymate/review", "Review", "repeat", "1.2", "Spaced-repetition review", ["Due cards today", "Confidence rating"]),
    I("/learn/studymate/labs", "Labs", "flask", "1.2", "Interactive labs and simulations", ["Science and maths simulations", "Offline-capable labs"]),
    I("/learn/studymate/helper", "AI study helper", "sparkle", "2.3", "Self-hosted Socratic AI tutor (13+, guardian-enabled)", ["Socratic hints, never answers", "Safety filter and logging", "Guardian can switch off"]),
    I("/learn/techkids", "TechKids", "code", "1.3", "My TechKids courses by plan tier", ["Enrolled courses", "Recommended next course"]),
    I("/learn/techkids/course", "Course", "code", "1.3", "Course modules and progress", ["Modules and lessons", "Project milestones"], hidden=True),
    I("/learn/techkids/lab", "Code lab", "terminal", "1.3", "Blockly, Scratch, Python (Pyodide) and HTML/JS sandbox", ["Runs in the browser", "Autosave", "Share to portfolio"], hidden=True),
    I("/learn/techkids/project", "Project board", "kanban", "1.3", "Project Kanban board", ["To do / doing / done", "Mentor feedback"], hidden=True),
    I("/learn/techkids/portfolio", "Portfolio", "folder", "1.3", "My portfolio of projects", ["Guardian-approved sharing", "Certificates"]),
    I("/learn/examprep", "ExamPrep", "exam", "2.1", "My exams and readiness", ["Target exams and dates", "Readiness score"]),
    I("/learn/examprep/mocks", "Mocks", "clock", "2.1", "Mock blueprints by exam", ["Full and sectional mocks", "Past attempts"]),
    I("/learn/examprep/cbt", "CBT simulator", "monitor", "2.1", "CBT simulator with server timer and autosave", ["Question navigator", "Server-side timer", "Autosave and resume"], hidden=True),
    I("/learn/examprep/report", "Mock report", "chart", "2.1", "Mock report: sections, gaps, add to roadmap", ["Score by section", "Gaps to roadmap"], hidden=True),
  ]},
  {"label": "Play and compete", "items": [
    I("/play", "MindGames", "puzzle", "2.2", "MindGames hub", ["Chess, Q-Maths, Q-Code, word-tile game, Q-Lang", "Daily puzzle"]),
    I("/play/chess", "Chess", "chess", "2.2", "Chess lobby: vs AI, casual, rated", ["Play the self-hosted engine", "Rated games with friends"]),
    I("/play/chess/game", "Chess game", "chess", "2.2", "Live chess game over WebSocket", ["Clock", "Move list", "Report a player"], hidden=True),
    I("/play/chess/puzzles", "Chess puzzles", "chess", "2.2", "Daily and themed puzzles", ["Puzzle rating", "Themes"], hidden=True),
    I("/play/qmaths", "Q-Maths Quest", "calc", "2.2", "Q-Maths Quest arcade and duels", ["Arcade levels", "Duels"]),
    I("/play/qcode", "Q-Code Quest", "code", "3.3", "Q-Code Quest worlds and levels", ["Worlds and levels", "Hints"]),
    I("/play/words", "Word tiles", "type", "3.3", "Original IQSkool word-tile game", ["Daily board", "Play a friend"]),
    I("/play/qlang", "Q-Lang", "globe", "3.3", "Phonics, spelling, Yoruba, Igbo, Hausa, French", ["Language tracks", "Speaking practice"]),
    I("/play/leagues", "Leagues", "trophy", "2.2", "Weekly leagues", ["League table", "Promotion and relegation"]),
    I("/play/tournaments", "Tournaments", "flag", "2.2", "Tournaments", ["Upcoming", "My results"]),
    I("/learn/olympiad", "Olympiad", "medal", "3.1", "Daily challenge and my contests", ["Daily challenge", "Registered contests", "Certificates"]),
    I("/learn/olympiad/contest", "Contest", "medal", "3.1", "Live contest in secure mode", ["Secure mode", "Timer"], hidden=True),
  ]},
  {"label": "Library", "items": [
    I("/library", "My library", "library", "2.7", "eBooks, workbooks, software and tools I can use", ["Granted items", "Offline downloads"]),
    I("/library/read", "Reader", "book", "2.7", "eBook reader with read-aloud and offline", ["Read aloud", "Progress"], hidden=True),
    I("/library/tool", "Tool launcher", "tool", "2.7", "Launch a software or ed-tool item with its licence", ["Licence check"], hidden=True),
  ]},
]}

ROLES["parent"] = {"label": "Parent", "home": "/parent", "accent": "violet", "groups": [
  {"label": "Overview", "items": [
    I("/parent", "Home", "home", "0.8", "Family overview: each child's week at a glance", ["Per-child cards", "Alerts that need you", "Plan and renewal"]),
    I("/parent/children", "Children", "users", "1.5", "Children list and add a child", ["Add child (under-13 profiles)", "Child login settings"]),
    I("/parent/child", "Child progress", "chart", "1.5", "One child's progress per module", ["Module progress", "Time spent", "Strengths and gaps"], hidden=True),
    I("/parent/reports", "Weekly reports", "file", "1.5", "Weekly reports", ["Email and in-app", "Download PDF"]),
  ]},
  {"label": "Safety and control", "items": [
    I("/parent/consent", "Consents", "shield", "1.5", "Consents per child", ["Grant or revoke", "History"]),
    I("/parent/approvals", "Approvals", "check", "1.5", "Portfolio, friends and events to approve", ["Approve or decline", "Auto-approve rules"]),
    I("/parent/wellbeing", "Wellbeing", "heart", "1.5", "Screen time, bedtime and chat settings", ["Daily limits", "Bedtime", "Chat off by default"]),
    I("/parent/ai", "AI helper", "sparkle", "2.3", "Turn the AI study helper on or off, see usage", ["Per-child switch", "Usage summary"]),
    I("/parent/devices", "Devices", "device", "1.5", "Trusted devices", ["Child devices", "Sign out a device"]),
  ]},
  {"label": "Learning extras", "items": [
    I("/library", "Library", "library", "2.7", "Family library: buy and grant Resource Hub items to each child", ["Grant to a child", "Purchases"]),
    I("/parent/tutors", "Find a tutor", "search", "4.x", "Find and book Ed-Connect tutors", ["Verified tutors", "Book and pay"]),
    I("/parent/billing", "Family plan", "wallet", "1.5", "Family / Family Plus plan management", ["Change plan", "Invoices", "Add a child seat"]),
  ]},
]}

ROLES["teacher"] = {"label": "Teacher", "home": "/teach", "accent": "teal", "groups": [
  {"label": "Overview", "items": [
    I("/teach", "Home", "home", "0.8", "Teacher / EdNet home: classes, tasks, growth", ["Today's classes", "Marking queue", "CPD progress"]),
  ]},
  {"label": "Classroom", "items": [
    I("/teach/classes", "Classes", "users", "1.7", "My classes", ["Create class", "Join codes"]),
    I("/teach/class", "Class", "users", "1.7", "Class roster, join code and progress", ["Roster", "Progress heatmap"], hidden=True),
    I("/teach/assignments", "Assignments", "clipboard", "1.7", "Cross-module assignments", ["Assign from any module", "Due dates", "Auto-marking"]),
    I("/teach/mocks", "Class mocks", "clock", "2.1", "Schedule class mocks", ["Pick blueprint", "Schedule window", "Results"]),
    I("/teach/gradebook", "Gradebook", "grid", "2.4", "Gradebook", ["Scores by assignment", "Export"]),
    I("/teach/report-comments", "Report comments", "message", "2.4", "Report-card comment drafts", ["AI drafts you approve", "Bulk edit"]),
  ]},
  {"label": "Plan and resources", "items": [
    I("/teach/planner", "Planner", "calendar", "2.4", "Planner and timetable", ["Week view", "Link lessons"]),
    I("/teach/lesson-plans", "Lesson plans", "edit", "2.4", "Lesson plans with self-hosted AI draft", ["Templates", "AI first draft"]),
    I("/teach/ai/worksheet", "AI worksheet", "sparkle", "2.4", "AI worksheet and quiz draft", ["Draft from topic", "Edit before use"]),
    I("/teach/resources", "Resources", "folder", "2.4", "Resource library", ["Search and filter", "Assign to class"]),
    I("/teach/resource", "Resource", "file", "2.4", "Resource detail, download and assign", ["Preview", "Assign"], hidden=True),
    I("/teach/collections", "Collections", "layers", "2.4", "My collections", ["Group resources", "Share with colleagues"]),
    I("/library", "Library", "library", "2.7", "My Resource Hub library", ["Licensed items", "Assign to class"]),
  ]},
  {"label": "Growth (EdNet)", "items": [
    I("/teach/growth", "Growth", "trend", "2.4", "Growth dashboard", ["CPD hours", "Credentials", "Goals"]),
    I("/teach/cpd", "Short courses", "award", "2.4", "CPD course catalogue", ["Enrol", "Progress"]),
    I("/teach/cpd/course", "Course", "award", "2.4", "CPD course", ["Lessons", "Practicum"], hidden=True),
    I("/teach/certificates", "Certificates", "medal", "2.4", "My credentials", ["Verifiable links"]),
    I("/teach/appraisal", "Appraisal", "target", "3.4", "My appraisal: self-review, evidence, sign-off", ["Self-review", "Evidence", "Sign-off"]),
    I("/teach/profile", "Educator profile", "badge", "3.4", "Verified educator profile", ["Public profile", "Verification"]),
  ]},
  {"label": "Ed-Connect", "items": [
    I("/teach/connect", "Communities", "message", "3.4", "Communities", ["Subject groups", "Moderated posts"]),
    I("/teach/mentoring", "Mentoring", "users", "3.4", "Mentoring", ["Find a mentor", "Sessions"]),
    I("/teach/events", "Events", "calendar", "3.4", "Webinars and events", ["Register", "Recordings"]),
    I("/teach/jobs", "Jobs", "briefcase", "3.4", "Job board", ["Apply", "Saved jobs"]),
  ]},
]}

ROLES["tutor"] = {"label": "Tutor", "home": "/tutor", "accent": "teal", "groups": [
  {"label": "Overview", "items": [
    I("/tutor", "Home", "home", "4.x", "Tutor home: bookings, earnings, reviews", ["Upcoming sessions", "Earnings this month", "Reviews"]),
    I("/tutor/students", "Students", "users", "4.x", "Learners I teach (guardian-approved)", ["Progress per learner", "Notes"]),
  ]},
  {"label": "Marketplace", "items": [
    I("/tutor/listing", "My listing", "badge", "4.x", "Marketplace listing", ["Subjects and rates", "Verification status"]),
    I("/tutor/schedule", "Schedule", "calendar", "4.x", "Availability and schedule", ["Weekly availability", "Time off"]),
    I("/tutor/sessions", "Sessions", "video", "4.x", "Sessions", ["Join session", "Session notes", "Safeguarding rules"]),
    I("/tutor/reviews", "Reviews", "star", "4.x", "Ratings and reviews from parents", ["Reply to reviews"]),
    I("/tutor/payouts", "Payouts", "wallet", "4.x", "Payouts", ["Bank details", "Payout history"]),
  ]},
  {"label": "Teaching tools", "items": [
    I("/teach/resources", "Resources", "folder", "2.4", "EdNet resource library", ["Search and filter"]),
    I("/teach/lesson-plans", "Lesson plans", "edit", "2.4", "Lesson plans", ["AI first draft"]),
    I("/teach/cpd", "Short courses", "award", "2.4", "CPD courses", ["Enrol"]),
  ]},
]}

ROLES["school"] = {"label": "School or club", "home": "/school", "accent": "blue", "groups": [
  {"label": "Overview", "items": [
    I("/school", "Home", "home", "0.8", "School or club home: seats, usage, alerts", ["Seats used", "Active learners", "Teacher activity"]),
    I("/school/reports", "Reports", "chart", "2.5", "Reports by class and subject", ["Attainment", "Usage", "Export"]),
  ]},
  {"label": "People", "items": [
    I("/school/classes", "Classes", "users", "1.7", "Classes", ["Create classes", "Assign teachers"]),
    I("/school/teachers", "Teachers", "user", "1.7", "Teachers", ["Invite", "Roles"]),
    I("/school/roster-import", "Roster import", "upload", "1.7", "CSV roster import", ["Template", "Validation report"]),
  ]},
  {"label": "Programmes", "items": [
    I("/school/olympiad", "Olympiad", "medal", "3.1", "Olympiad teams and entries", ["Register teams", "Results"]),
    I("/school/appraisal/frameworks", "Appraisal frameworks", "target", "3.4", "Appraisal frameworks", ["Standards", "Rubrics"]),
    I("/school/appraisal/cycles", "Appraisal cycles", "repeat", "3.4", "Appraisal cycles", ["Open a cycle", "Track sign-off"]),
    I("/school/appraisal/observe", "Observations", "eye", "3.4", "Lesson observation form (offline-capable)", ["Offline form", "Evidence upload"]),
    I("/school/staff-cpd", "Staff CPD", "award", "3.4", "Staff CPD", ["Assign courses", "Completion"]),
  ]},
  {"label": "Billing and data", "items": [
    I("/school/seats", "Seats", "ticket", "2.5", "Seats at the school price per learner per year", ["Buy seats", "Assign seats"]),
    I("/school/billing", "Billing", "wallet", "2.5", "Invoices, purchase orders, per-term billing", ["Invoices", "Purchase orders"]),
    I("/school/data", "Data", "database", "2.5", "Exports and data-processing agreement", ["DPA", "Exports"]),
  ]},
]}

ROLES["judge"] = {"label": "Judge", "home": "/judge", "accent": "amber", "groups": [
  {"label": "Olympiad judging", "items": [
    I("/judge", "Home", "home", "3.1", "Judge home: assigned contests and deadlines", ["Assigned contests", "Deadlines"]),
    I("/judge/papers", "Papers", "file", "3.1", "Assigned papers (anonymised)", ["Blind marking"]),
    I("/judge/marking", "Marking", "check", "3.1", "Marking with rubric", ["Rubric", "Second marking"]),
    I("/judge/appeals", "Appeals", "flag", "3.1", "Appeals", ["Review", "Decision log"]),
  ]},
]}

ROLES["sponsor"] = {"label": "Sponsor", "home": "/sponsor", "accent": "amber", "groups": [
  {"label": "Sponsorship", "items": [
    I("/sponsor", "Home", "home", "3.1", "Funded seats, prizes and impact", ["Seats funded", "Impact summary"]),
    I("/sponsor/seats", "Funded seats", "ticket", "3.1", "Seats you fund and where they go", ["Allocate to schools"]),
    I("/sponsor/prizes", "Prizes", "gift", "3.1", "Olympiad prizes", ["Prize pool", "Winners"]),
    I("/sponsor/impact", "Impact report", "chart", "3.1", "Impact report (aggregated, no child data)", ["Download report"]),
  ]},
]}

ROLES["author"] = {"label": "Author", "home": "/author", "accent": "violet", "groups": [
  {"label": "Overview", "items": [
    I("/author", "Home", "home", "1.1", "Author home: drafts, reviews, publishing", ["My drafts", "Review feedback", "Sales (Resource Hub)"]),
    I("/author/review", "Review queue", "check", "1.1", "Content waiting for review (reviewers) or my items in review", ["Approve or request changes", "Safety checklist"]),
  ]},
  {"label": "Curriculum", "items": [
    I("/author/skills", "Skill graph", "graph", "1.1", "Skill graph", ["Skills and prerequisites"]),
    I("/author/levels", "StudyMate levels", "layers", "1.1", "StudyMate levels and subjects", ["Levels", "Subjects and topics"]),
    I("/author/lessons", "Lessons", "play", "1.1", "Lessons", ["Editor", "Media", "Low-data version"]),
    I("/author/items", "Questions", "help", "1.1", "Items (questions)", ["Item editor", "Distractor drafts", "Tags"]),
    I("/author/labs", "Labs", "flask", "1.1", "Labs", ["Lab config", "Test runs"]),
    I("/author/courses", "TechKids courses", "code", "1.1", "TechKids courses", ["Modules", "Projects"]),
  ]},
  {"label": "Publishing", "items": [
    I("/author/ebooks", "eBooks", "book", "2.7", "eBooks and workbooks for the Resource Hub", ["Upload", "Preview", "Price"]),
    I("/author/ednet", "EdNet content", "award", "2.4", "CPD courses and teacher resources", ["Course builder"]),
    I("/author/earnings", "Earnings", "wallet", "4.x", "Royalties and sales", ["Sales", "Payouts"]),
  ]},
]}

ROLES["game-manager"] = {"label": "Game manager", "home": "/game-manager", "accent": "pink", "groups": [
  {"label": "Overview", "items": [
    I("/game-manager", "Home", "home", "2.2", "Games and competitions overview", ["Live games", "Reports to review", "Upcoming events"]),
  ]},
  {"label": "MindGames", "items": [
    I("/game-manager/puzzles", "Puzzles", "puzzle", "2.2", "Chess puzzles and daily puzzles", ["Puzzle sets", "Schedule"]),
    I("/game-manager/quests", "Quest levels", "map", "3.3", "Q-Maths, Q-Code and Q-Lang level editor", ["Level editor", "Difficulty curve"]),
    I("/game-manager/words", "Word lists", "type", "3.3", "Word-tile dictionaries per band", ["Child-safe word lists"]),
    I("/game-manager/leagues", "Leagues", "trophy", "2.2", "Weekly leagues", ["Tiers", "Rewards"]),
    I("/game-manager/tournaments", "Tournaments", "flag", "2.2", "Tournaments", ["Create", "Pairings", "Results"]),
  ]},
  {"label": "Olympiad", "items": [
    I("/game-manager/seasons", "Seasons", "calendar", "3.1", "Olympiad seasons", ["Season calendar", "Stages"]),
    I("/game-manager/contests", "Contests", "medal", "3.1", "Contests", ["Create", "Papers", "Judges"]),
    I("/game-manager/integrity", "Integrity", "shield", "3.1", "Fair-play and integrity review", ["Flags", "Decisions"]),
    I("/game-manager/ratings", "Ratings", "chart", "3.1", "Ratings and leaderboards", ["Recalculate", "Public boards"]),
  ]},
]}

ROLES["exam-manager"] = {"label": "Exam manager", "home": "/exam-manager", "accent": "blue", "groups": [
  {"label": "Overview", "items": [
    I("/exam-manager", "Home", "home", "2.1", "ExamPrep overview: exams, item bank health, results", ["Exams live", "Item bank coverage", "Upcoming exam dates"]),
  ]},
  {"label": "ExamPrep", "items": [
    I("/exam-manager/exams", "Exams", "exam", "2.1", "Exams (WAEC, NECO, JAMB, BECE, IGCSE…)", ["Exam calendar", "Syllabus links"]),
    I("/exam-manager/blueprints", "Blueprints", "layers", "2.1", "Mock blueprints", ["Sections", "Timing", "Marking"]),
    I("/exam-manager/item-bank", "Item bank", "database", "2.1", "Exam item bank", ["Coverage by syllabus", "Item statistics"]),
    I("/exam-manager/mocks", "Mocks", "clock", "2.1", "Scheduled national mocks", ["Windows", "Capacity"]),
    I("/exam-manager/results", "Results", "chart", "2.1", "Results and item analysis", ["Score distribution", "Bad-item flags"]),
  ]},
]}

ROLES["safeguarding"] = {"label": "Safeguarding", "home": "/safeguarding", "accent": "red", "groups": [
  {"label": "Safeguarding", "items": [
    I("/safeguarding", "Queue", "shield", "0.10", "Safeguarding queue (SLA timers)", ["Priority queue", "SLA timers"]),
    I("/safeguarding/reports", "Reports", "flag", "0.10", "Safety reports from users", ["Triage", "Escalate"]),
    I("/safeguarding/moderation", "Moderation", "eye", "3.4", "Ed-Connect and chat moderation", ["Flagged posts", "Actions"]),
    I("/safeguarding/ai-review", "AI safety review", "sparkle", "2.3", "AI tutor safety flags", ["Flagged conversations", "Model feedback"]),
    I("/safeguarding/consents", "Consents", "check", "0.10", "Consent records and disputes", ["Lookup", "Revoke"]),
    I("/safeguarding/incidents", "Incidents", "alert", "0.10", "Incident log and referrals", ["Case notes", "Referrals"]),
  ]},
]}

ROLES["support"] = {"label": "Support", "home": "/support", "accent": "teal", "groups": [
  {"label": "Support desk", "items": [
    I("/support", "Tickets", "inbox", "0.10", "Support desk", ["Queue", "Macros", "SLA"]),
    I("/support/users", "User lookup", "search", "0.10", "Find an account (read-only, audited)", ["Lookup", "Resend verification"]),
    I("/support/schools", "Schools", "building", "0.10", "School onboarding and verification help", ["Demo requests", "Quotes"]),
    I("/support/help-articles", "Help articles", "help", "0.10", "Help centre articles", ["Edit", "Publish"]),
  ]},
]}

ROLES["finance"] = {"label": "Finance", "home": "/finance", "accent": "amber", "groups": [
  {"label": "Finance", "items": [
    I("/finance", "Overview", "chart", "0.10", "Revenue, MRR, failed payments", ["MRR", "Churn", "Failed payments"]),
    I("/finance/orders", "Orders", "cart", "0.10", "Orders", ["Search", "Receipts"]),
    I("/finance/invoices", "Invoices", "file", "2.5", "School invoices and purchase orders", ["Issue", "Mark paid"]),
    I("/finance/refunds", "Refunds", "repeat", "0.10", "Refunds", ["Approve", "History"]),
    I("/finance/payouts", "Payouts", "wallet", "4.x", "Tutor and author payouts", ["Batches", "Statements"]),
    I("/finance/affiliates", "Affiliates", "link", "2.7", "Affiliate partners, clicks, conversions, commission", ["Partners", "Reconcile"]),
  ]},
]}

ROLES["admin"] = {"label": "Admin", "home": "/admin", "accent": "pink", "groups": [
  {"label": "Overview", "items": [
    I("/admin", "Overview", "home", "0.10", "Platform overview: health, sign-ups, queues", ["Health", "Sign-ups", "Queues by team"]),
    I("/admin/demo-pipeline", "Demo pipeline", "activity", "L.1", "End-to-end demo pipeline", ["Run the journey", "Check results"]),
  ]},
  {"label": "People", "items": [
    I("/admin/users", "Users and roles", "users", "0.10", "Users, staff roles and invitations", ["Search", "Grant staff roles", "Lock / unlock"]),
    I("/admin/orgs", "Organisations", "building", "0.10", "Organisations and school verification", ["Verify schools", "Merge duplicates"]),
    I("/admin/preview", "Preview a role", "eye", "0.10", "Preview any role's dashboard with demo data", ["Read-only preview"]),
  ]},
  {"label": "Catalogue", "items": [
    I("/admin/catalog", "Price book", "tag", "0.10", "Products and price book", ["Plans", "Discounts", "Regions"]),
    I("/admin/resource-hub", "Resource Hub", "library", "2.7", "Catalogue, safety review and licences", ["Items", "Review", "Licences"]),
    I("/admin/ednet", "EdNet", "award", "2.4", "CPD courses, credentials, resource review", ["Courses", "Credentials"]),
  ]},
  {"label": "Platform", "items": [
    I("/admin/features", "Feature switches", "toggle", "0.10", "Feature switches and early access", ["Global", "Per organisation"]),
    I("/admin/broadcasts", "Broadcasts", "megaphone", "L.1", "Broadcasts", ["Audience", "Schedule"]),
    I("/admin/ai", "AI models", "sparkle", "2.3", "Self-hosted model deployments, prompts, evals", ["Deployments", "Prompt versions", "Eval gate"]),
    I("/admin/data-requests", "Data requests", "database", "L.1", "Export and deletion requests", ["Queue", "Deadlines"]),
    I("/admin/audit", "Audit log", "list", "0.10", "Audit log", ["Search", "Export"]),
    I("/admin/ui", "Design system", "palette", "0.5", "Design-system gallery", ["Components", "Tokens"]),
  ]},
]}

ACCOUNT = {"label": "Account", "groups": [
  {"label": "Account", "items": [
    I("/notifications", "Notifications", "bell", "1.4", "In-app notifications", ["Unread", "Mark all read"]),
    I("/account/profile", "Profile", "user", "0.8", "Profile", ["Name", "Avatar", "Language"]),
    I("/account/security", "Security", "lock", "0.8", "Password, two-factor and sessions", ["Change password", "Two-factor", "Sessions"]),
    I("/account/devices", "Devices", "device", "0.8", "Trusted devices", ["Trusted devices", "Sign out"]),
    I("/account/notifications", "Notification settings", "bell", "0.8", "Notification preferences", ["Email", "Push", "WhatsApp"]),
    I("/account/billing", "Billing", "wallet", "0.8", "Plan, invoices, change or cancel", ["Plan", "Invoices"], adult=True),
    I("/account/privacy", "Privacy", "shield", "0.8", "Export, delete, consents", ["Download my data", "Delete account"]),
    I("/account/achievements", "Achievements", "medal", "0.8", "Badges and certificates", ["Badges", "Certificates"]),
    I("/account/api-tokens", "App tokens", "key", "2.6", "App tokens (adults only)", ["Create", "Revoke"], adult=True),
  ]},
]}

out = {"_comment": "IQSkool dashboards: roles -> sidebar groups -> pages. Read by includes/dashboard_functions.php and scaffold.py. "
       "An item marked hidden is a detail page (not in the sidebar); adult = adults only. Spec: docs/roles.md, docs/a0_dev.md §0.8",
       "roles": ROLES, "account": ACCOUNT}
Path(__file__).resolve().parents[3].joinpath("config/dashboards.json").write_text(json.dumps(out, indent=1, ensure_ascii=False) + "\n", encoding="utf-8")
