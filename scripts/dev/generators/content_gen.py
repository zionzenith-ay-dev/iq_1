import importlib.util, sys
from pathlib import Path
sys.path.insert(0, "/tmp/claude-0/-home-user-iq-1/d40a98ab-7342-5bd8-8571-0745bac5d8ed/scratchpad")
from content_tk import TK
spec=importlib.util.spec_from_file_location("sc","scaffold.py"); sc=importlib.util.module_from_spec(spec); sys.modules["sc"]=sc; sys.argv=["x"]; spec.loader.exec_module(sc)
HDR="> Owner: Curriculum / content team · Last reviewed: 2026-11-18 · Status: Outline (approved structure; lessons and items are produced through [OPERATIONS.md P5](/docs/OPERATIONS.md) and [content-guide.md](/docs/content-guide.md))\n\n"
def w(p,s): Path(p).write_text(s)

# TechKids
for slug,title,lo,hi,tier in sc.TECHKIDS_COURSES:
    weeks,rt,outs,mods,projs=TK[slug]
    s=f"# TechKids course: {title}\n\n"+HDR
    s+=f"| Field | Value |\n|---|---|\n| Slug | `{slug}` |\n| Ages | {lo}–{hi} (shown to learners in this range; band-adapted UI) |\n| Course fee | **₦{ {'pro':4500,'elite':6500,'genius':9000}[tier]*-(-weeks//4):,}** one-off per learner ({tier.title()} level); Module 1 free |\n| Duration | About {weeks} weeks at 2–3 sessions a week |\n| Runtime | {rt} |\n| Certificate | IQSkool TechKids certificate (verifiable) on passing the final project |\n\n"
    s+="## Learning outcomes\n\n"+"".join(f"- {o}\n" for o in outs)
    s+="\n## Modules\n\n"+"".join(f"{i}. {m}\n" for i,m in enumerate(mods,1))
    s+="\nEach module: short lessons, guided exercises with visible tests (hidden tests on the server), a quiz, and a badge.\n"
    s+="\n## Projects (Kanban milestones)\n\n"+"".join(f"- {p}\n" for p in projs)
    s+="\n## Assessment\n\nExercises auto-graded (re-run server-side); projects scored with a rubric (works as intended, code/design quality, creativity, explanation) by a reviewer; certificate at ≥ 70%.\n"
    s+="\n## Safety notes\n\nNo personal data in projects; portfolio items private by default and public only with guardian approval; no real accounts, payments or public posting during labs.\n"
    w(f"content/techkids/{slug}/README.md",s)

# StudyMate topics per level/subject
TOP={
("elementary","mathematics"):["Numbers and place value","Addition and subtraction","Multiplication and division","Fractions and decimals","Money (₦) and measurement","Time","Shapes and geometry","Data and graphs","Word problems"],
("elementary","english-language"):["Phonics and reading","Vocabulary","Grammar: parts of speech","Punctuation","Comprehension","Spelling","Composition and letter writing","Speaking and listening"],
("elementary","basic-science-technology"):["Living and non-living things","Plants and animals","The human body and health","Materials","Energy, light and sound","Weather and the environment","Simple machines","Basic computer studies"],
("elementary","social-studies"):["Family and community","Culture and festivals","Nigeria: states and symbols","Rights and responsibilities","Transport and communication","Safety at home and school"],
("elementary","verbal-reasoning"):["Analogies","Odd one out","Word codes","Synonyms and antonyms","Sentence completion","Sequences of letters"],
("elementary","quantitative-reasoning"):["Number patterns","Missing numbers","Number analogies","Simple operations puzzles","Shape patterns"],
("middle-school","mathematics"):["Whole numbers and number bases","Fractions, decimals and percentages","Ratio, proportion and rates","Algebraic expressions","Linear equations and inequalities","Geometry and constructions","Mensuration","Statistics and probability","Everyday arithmetic"],
("middle-school","english-language"):["Comprehension and summary","Grammar and usage","Vocabulary development","Essay and letter writing","Oral English: sounds and stress","Literature: prose, poetry, drama"],
("middle-school","basic-science"):["Living things and cells","Human body systems","Health and nutrition","Matter and its properties","Energy and forces","Earth and space","Environment and conservation"],
("middle-school","basic-technology"):["Safety in workshops","Materials and their uses","Technical drawing basics","Simple tools and machines","Electricity basics","Maintenance"],
("middle-school","social-studies"):["Social environment","Culture and socialisation","Citizenship and government","Social issues","Economic activities","National unity"],
("middle-school","business-studies"):["Commerce basics","Office practice","Book-keeping","Keyboarding","Consumer education","Entrepreneurship"],
("middle-school","computer-studies"):["Computer parts","Operating systems","Word processing","Spreadsheets","Internet and safety","Introduction to programming"],
("middle-school","french"):["Greetings and introductions","Numbers and time","Family and school","Daily routines","Food and shopping","Simple writing"],
("high-school","mathematics"):["Number and numeration","Indices and logarithms","Algebra: equations, quadratics, inequalities","Sequences and series","Coordinate geometry","Trigonometry","Mensuration","Statistics and probability","Vectors and matrices (intro)","Calculus (intro)"],
("high-school","further-mathematics"):["Sets and logic","Functions","Polynomials","Matrices and determinants","Vectors","Calculus","Statics and dynamics","Probability distributions"],
("high-school","english-language"):["Comprehension","Summary","Essay writing (argumentative, narrative, letters, articles)","Lexis and structure","Oral English","Register"],
("high-school","physics"):["Measurement and units","Motion and forces","Work, energy and power","Heat","Waves, light and sound","Electricity and magnetism","Modern physics"],
("high-school","chemistry"):["Particulate nature of matter","Atomic structure and bonding","Stoichiometry","Acids, bases and salts","Redox and electrochemistry","Rates and equilibrium","Organic chemistry","Practical chemistry"],
("high-school","biology"):["Cell biology","Classification","Nutrition","Transport and respiration","Reproduction","Genetics and evolution","Ecology","Practical biology"],
("high-school","economics"):["Basic concepts","Demand and supply","Production and costs","Market structures","Money and banking","National income","Public finance","International trade"],
("high-school","government"):["Basic concepts of government","Constitutions","Arms of government","Political parties and elections","Nigerian political history","International organisations"],
("high-school","literature-in-english"):["Prose","Drama","Poetry (African and non-African)","Literary terms","Set texts (current syllabus)","Essay technique"],
("high-school","geography"):["Map reading","Physical geography","Climate and vegetation","Population","Economic geography","Geography of Nigeria and Africa"],
("high-school","accounting"):["Principles of book-keeping","Ledgers and trial balance","Final accounts","Control accounts","Partnership accounts","Public sector accounting basics"],
("high-school","computer-science"):["Computer systems","Data representation","Algorithms and flowcharts","Programming (Python)","Databases","Networks and the internet","Computer ethics"],
("high-school","agricultural-science"):["Agricultural ecology","Soil science","Crop production","Animal production","Farm mechanisation","Agricultural economics"],
("high-school","civic-education"):["Values and citizenship","Human rights","Rule of law","Democracy","National consciousness","Drug abuse and social issues"],
("a-level","mathematics"):["Pure: algebra and functions","Pure: calculus","Pure: trigonometry and series","Statistics","Mechanics"],
("a-level","further-mathematics"):["Complex numbers","Matrices","Further calculus","Differential equations","Further statistics and mechanics"],
("a-level","physics"):["Mechanics","Materials","Waves","Electricity","Fields","Nuclear and particle physics","Practical skills"],
("a-level","chemistry"):["Physical chemistry","Inorganic chemistry","Organic chemistry","Analysis and spectroscopy","Practical skills"],
("a-level","biology"):["Biological molecules","Cells","Exchange and transport","Genetics and evolution","Energy transfers","Ecology","Practical skills"],
("a-level","economics"):["Microeconomics","Market failure","Macroeconomics","International economics","Development economics"],
("a-level","computer-science"):["Programming","Data structures and algorithms","Computer systems","Networks","Databases","Theory of computation","Project"],
("a-level","english-literature"):["Drama","Poetry","Prose","Unseen texts","Literary criticism","Coursework"],
}
LV={"elementary":"Common Entrance at the end of Primary 6","middle-school":"BECE at the end of JSS 3","high-school":"WAEC, NECO, JAMB UTME, Post-UTME, IGCSE, SAT","a-level":"A-Level (AS and A2)"}
for slug,title,classes,ages,subs in sc.STUDYMATE_LEVELS:
    s=f"# StudyMate level: {title}\n\n"+HDR
    s+=f"| Field | Value |\n|---|---|\n| Classes | {classes} |\n| Ages | {ages} |\n| Subjects | {', '.join(x.replace('-',' ').title() for x in subs)} |\n| Frameworks | NG-NERDC first; UK, Ghana (NaCCA), Kenya (CBC) and US mappings as packs |\n| Exams prepared for | {LV[slug]} |\n\n"
    s+="## Roadmap rules\n\n- Diagnostic per subject seeds mastery; the roadmap follows prerequisites and the school term calendar.\n- Daily session: 1 lesson or lab + adaptive practice + spaced review (10–15 min for ages 5–7, 20–40 min for older learners).\n- Weak skills found in ExamPrep mocks are added to the roadmap automatically.\n- Parents see weekly progress; teachers can assign units.\n\n## Subjects\n\n"
    s+="".join(f"- [{x.replace('-',' ').title()}](./{x}/README.md)\n" for x in subs)
    w(f"content/studymate/{slug}/README.md",s)
    for sub in subs:
        t=TOP[(slug,sub)]
        s=f"# StudyMate {title}: {sub.replace('-',' ').title()}\n\n"+HDR
        s+=f"Level: {title} ({classes}). Skill codes follow `SUBJECT.STRAND.TOPIC` in the unified skill graph.\n\n## Topics (in teaching order)\n\n"
        s+="".join(f"{i}. {x}\n" for i,x in enumerate(t,1))
        s+="\n## Per topic\n\n| Item | Target |\n|---|---|\n| Lessons | 2–4 short lessons with worked examples and read-aloud (younger bands) |\n| Practice items | 40+ items across difficulty 1–4, each with 2 hints and a worked solution |\n| Labs | Where useful (simulations, manipulatives) |\n| Assessment | End-of-topic quiz (8–10 items) |\n\n## Sources and licences\n\nOriginal IQSkool items by default; licensed past questions only with a recorded licence.\n"
        w(f"content/studymate/{slug}/{sub}/README.md",s)

EX={"common-entrance":("National Common Entrance Examination into Federal Unity Colleges (NECO)","Primary 6 leavers","English Language, Mathematics, and general/reasoning papers","Objective (multiple choice)"),
"bece":("Basic Education Certificate Examination (state/NECO/WAEC)","JSS 3","English, Mathematics, Basic Science and Technology, Social and Citizenship Studies, and others","Objective + theory"),
"waec-wassce":("West African Senior School Certificate Examination","SSS 3","English, Mathematics + electives (sciences, arts, commercial)","Objective + theory (+ practicals)"),
"neco-ssce":("NECO Senior School Certificate Examination","SSS 3","English, Mathematics + electives","Objective + theory (+ practicals)"),
"jamb-utme":("JAMB Unified Tertiary Matriculation Examination","SSS 3 / school leavers","Use of English + 3 subjects for the chosen course","Computer-based test (CBT), multiple choice, timed"),
"post-utme":("University post-UTME screening","UTME candidates","Varies by university (often English, Maths, General Paper)","Usually CBT"),
"igcse":("Cambridge IGCSE / UK GCSE","Ages 14–16","Per board and subject","Written papers + coursework/practicals"),
"a-level":("Cambridge International / UK A-Level","Ages 16–18","Per board and subject","AS and A2 written papers + practicals"),
"sat":("SAT (College Board)","Ages 15–18 applying to US universities","Reading and Writing, Math","Digital, adaptive")}
for slug,title,level in sc.EXAMS:
    full,who,subjects,fmt=EX[slug]
    s=f"# ExamPrep: {title}\n\n"+HDR
    s+=f"| Field | Value |\n|---|---|\n| Exam | {full} |\n| Candidates | {who} |\n| StudyMate level | {level} |\n| Subjects | {subjects} |\n| Format | {fmt} |\n\n> Exam formats, subject lists and timings change. **Verify the current format with the exam body before building each blueprint**, and record the source and date in the blueprint.\n\n"
    s+="## Mock blueprints\n\n| Blueprint | Contents |\n|---|---|\n| Topic quiz | 10–20 items on one topic, untimed or timed |\n| Section mock | One subject, exam timing |\n| Full mock | All papers/subjects in exam conditions (CBT simulator where the exam is computer-based) |\n\nEach blueprint lists sections, item counts by skill, duration and rules (calculator, navigation, review flags).\n\n"
    s+="## Item sources and licences\n\nOriginal items written to the syllabus by default; past questions only with a licence from the exam body or publisher, recorded per item.\n\n## Reports\n\nScore by section, gap analysis mapped to StudyMate skills, predicted score after ≥ 2 mocks.\n"
    w(f"content/examprep/{slug}/README.md",s)

MG={"chess":("Chess","Lessons from piece moves to tactics; vs AI levels; daily puzzles (themes: forks, pins, mates); rated and casual games within age band; tournaments (Swiss, Arena, school leagues)","Open-source engine with a compatible licence for AI play and post-game analysis only; puzzles curated with solutions"),
"qmaths":("Q-Maths Quest","Mental arithmetic sprints, times-table battles, fraction and geometry builders, logic and IQ puzzles; real-time duels","Every level mapped to StudyMate maths skills; play updates mastery"),
"qcode":("Q-Code Quest","Story worlds (e.g. Lagos Lagoon, Sahel Skies, Kilimanjaro Climb); sequencing → loops → conditionals → functions → variables → debugging; blocks → Python/JavaScript","Each level: grid/map, goal, allowed blocks, solution, star criteria; server replays solutions"),
"words":("Original word-tile game","Original IQSkool name, board, tiles and scoring (not a copy of any brand-name game); vs AI, async and timed play; classroom vocabulary mode","Open or licensed word lists; offensive words filtered by band; African English and Pidgin word packs"),
"qlang":("Q-Lang","English phonics (5–7), spelling bee, vocabulary, grammar; Yoruba, Igbo, Hausa (heritage), French; proverbs and stories","Native-speaker audio for every word; pronunciation practice is consent-gated; spaced-repetition decks")}
for slug,(t,content,rules) in MG.items():
    w(f"content/mindgames/{slug}/README.md",f"# MindGames: {t}\n\n"+HDR+f"## Content\n\n{content}.\n\n## Rules for content\n\n{rules}.\n\n## Safety\n\nNo free-text chat under 13 (preset emotes only); matchmaking within age band; display names only.\n")
w("content/olympiad/README.md","# Olympiad content\n\n"+HDR+"| Item | Plan |\n|---|---|\n| Subjects | Mathematics, Science, Informatics (coding), Language, Chess |\n| Divisions | By age band and class (Elementary, Middle School, High School, A-Level) |\n| Ladder | Daily challenge → weekly challenge → monthly contest → qualifier → national/regional final |\n| Problems | Easy to olympiad level; each with variants, full solution and marking scheme; double-reviewed |\n| Informatics | Problems with hidden tests judged by the code runner |\n| Certificates | Verifiable with QR code |\n\nSeason planning follows [OPERATIONS.md P14](/docs/OPERATIONS.md); avoid exam windows.\n")
CPD={"safeguarding-essentials":("Safeguarding Essentials","Recognise signs of harm, respond and report correctly, keep online sessions safe, Nigerian and international duties","Mandatory for tutors, mentors and staff; renewed yearly"),
"teaching-coding":("Teaching Coding in the Classroom","Teach Scratch and Python with TechKids labs, run projects, assess code fairly","For teachers new to computing"),
"assessment-and-marking":("Assessment and Marking","Design fair tests, use rubrics, WAEC-style marking, give useful feedback","Leads to Certified Exam Marker"),
"classroom-management":("Classroom Management","Routines, behaviour, large classes, inclusive practice","Practicum: observed lesson"),
"differentiated-instruction":("Differentiated Instruction","Plan for mixed abilities, use data from StudyMate, support and stretch","Practicum: differentiated lesson plan"),
"ai-in-the-classroom":("AI in the Classroom","Use IQSkool's self-hosted AI tools safely, check AI drafts, protect learner data","Covers EdNet AI drafts and limits")}
for slug,(t,cov,note) in CPD.items():
    w(f"content/ednet/cpd/{slug}/README.md",f"# EdNet CPD course: {t}\n\n"+HDR+f"| Field | Value |\n|---|---|\n| Covers | {cov} |\n| Format | Self-paced units (15–60 min) + optional cohort sessions |\n| CPD hours | 6–10 (set per final design) |\n| Assessment | Unit quizzes + practicum task + final assessment |\n| Credential | Verifiable certificate (Open Badges / W3C VC) |\n| Notes | {note} |\n\n## Units\n\n1. Why it matters\n2. Core ideas\n3. In practice (Nigerian classroom examples)\n4. Tools in IQSkool\n5. Practicum task\n6. Final assessment\n")
w("content/ednet/resources/README.md","# EdNet resource library\n\n"+HDR+"## Structure\n\nResources are tagged by framework, level (Elementary, Middle School, High School, A-Level), class, subject, term and week.\n\n| Kind | Examples |\n|---|---|\n| Lesson plan / lesson note | Objectives, activities, timing, assessment, differentiation |\n| Scheme of work | Term plan per class and subject |\n| Worksheet / question set | Drawn from the item bank |\n| Slides, rubrics, labs, videos | Ready to use or assign |\n\n## Launch target\n\n500+ resources for Elementary and Middle School Maths and English (step 2.4), then other subjects.\n\n## Contributions\n\nTeachers contribute with a licence choice (IQSkool, CC BY 4.0, school-internal); every contribution is reviewed before publishing.\n")
w("content/curriculum/skill-graph/README.md","# Unified skill graph\n\n"+HDR+"## Model\n\n- **Skill code:** `SUBJECT.STRAND.TOPIC.SKILL` (e.g. `MATH.ALG.LINEAR_EQ.ONE_VAR`).\n- **Prerequisites:** directed edges between skills (no cycles; checked on import).\n- **Framework map:** each skill maps to NG-NERDC (first), UK National Curriculum, Ghana NaCCA, Kenya CBC and US Common Core objectives with class and term.\n- **Levels:** Elementary, Middle School, High School, A-Level.\n\n## Files\n\n`skills.csv` (code, subject, title, band, difficulty) · `prerequisites.csv` · `framework_map.csv` — imported by `/admin/content/skills` into `cur_*` tables.\n\n## Process\n\nSubject experts draft per level; second expert reviews; import validates codes, cycles and coverage; changes are versioned.\n")
print("content done")
