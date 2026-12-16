import importlib.util, sys, uuid, json
sys.path.insert(0, "/tmp/claude-0/-home-user-iq-1/d40a98ab-7342-5bd8-8571-0745bac5d8ed/scratchpad")
from content_tk import TK
spec=importlib.util.spec_from_file_location("sc","scaffold.py"); sc=importlib.util.module_from_spec(spec); sys.modules["sc"]=sc; sys.argv=["x"]; spec.loader.exec_module(sc)
NS=uuid.UUID("6f1c2b8e-1a7d-4c55-9b0e-1d2c3a4b5c6d")
U=lambda k: str(uuid.uuid5(NS,k))
def q(v):
    if v is None: return "NULL"
    if isinstance(v,bool): return "1" if v else "0"
    if isinstance(v,(int,float)): return str(v)
    return "'"+str(v).replace("\\","\\\\").replace("'","''")+"'"
def head(name, desc, step):
    return (f"-- IQSkool — {desc}\n--\n-- File:    database/seeds/{name}\n-- Step:    {step} (docs/a0_dev.md)\n--\n"
            "-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.\n-- Load with: php scripts/db-seed.php\n\n")
def upsert(table, cols, rows, keys_update):
    out=[]
    for r in rows:
        upd=", ".join(f"{c} = VALUES({c})" for c in keys_update)
        out.append(f"INSERT INTO {table} ({', '.join(cols)}) VALUES ({', '.join(q(x) for x in r)})\n  ON DUPLICATE KEY UPDATE {upd};")
    return "\n".join(out)+"\n"
W=lambda p,s: open(p,"w").write(s)
R="database/seeds/reference/"

# regions
W(R+"regions.sql", head("reference/regions.sql","Price-book regions (Nigeria active; others open when prices are decided, D-02)","0.4")+
  "-- VAT rates for inactive regions are set when each market opens (tax advice per country).\n"+
  upsert("cat_regions",["code","name","currency","vat_bps","active"],[
    ("NG","Nigeria","NGN",750,True),("GH","Ghana","GHS",0,False),("KE","Kenya","KES",0,False),
    ("UK","United Kingdom","GBP",0,False),("US","United States","USD",0,False),("EU","European Union","EUR",0,False),
    ("CA","Canada","CAD",0,False),("EG","Egypt","EGP",0,False)],
    ["name","currency","vat_bps","active"]))
# policies
pol=[("privacy","Privacy notice"),("terms","Terms of service"),("children_privacy","Children's privacy notice"),
     ("ai_tutor","AI study buddy consent"),("voice_practice","Voice practice consent"),("portfolio_public","Public portfolio consent"),
     ("school_share","Sharing with a school")]
W(R+"policy_versions.sql", head("reference/policy_versions.sql","Policy versions (drafts until legal review; consent records point here)","0.4")+
  upsert("cns_policy_versions",["id","policy","version","jurisdiction","summary","published_at"],
    [(U("policy:"+p),p,"0.1-draft","GLOBAL",s+" — draft pending legal review","2026-11-18 00:00:00") for p,s in pol],["summary"]))
# features
fs=[("site.resource_hub","Public Resource Hub catalogue",True),("site.blog","Public blog",True),("site.contact_form","Contact and demo forms",True),
    ("auth.registration","Sign-up and sign-in (step 0.7)",False),("pay.paystack","Paystack checkout (step 0.9)",False),
    ("module.studymate","StudyMate (step 1.2)",False),("module.techkids","TechKids (step 1.3)",False),("module.examprep","ExamPrep (step 2.1)",False),
    ("module.mindgames","MindGames (step 2.2)",False),("module.ednet","EdNet (step 2.4)",False),("module.resource_library","Resource Hub library and reader (step 2.7)",False),
    ("module.olympiad","Olympiad (step 3.1)",False),("ai.tutor","Self-hosted AI tutor (step 2.3)",False)]
W(R+"feature_switches.sql", head("reference/feature_switches.sql","Default feature switches (modules switch on as each step ships)","0.4")+
  upsert("sys_feature_switches",["code","description","enabled"],fs,["description"]))
# price book
prods=[("plan.free","plan","free","Free",None,None,"learner",{"studymate.subjects":1,"examprep.mocks_per_month":2,"ai.hints_per_day":10},10,0),
 ("plan.pro","plan","pro","Pro",None,None,"learner",{"studymate.subjects":"all","techkids.tier":"pro","examprep.mocks_per_month":None,"ai.hints_per_day":100},20,450000),
 ("plan.elite","plan","elite","Elite",None,None,"learner",{"studymate.subjects":"all","techkids.tier":"elite","examprep.mocks_per_month":None,"ai.hints_per_day":200},30,650000),
 ("plan.genius","plan","genius","Genius",None,None,"learner",{"studymate.subjects":"all","techkids.tier":"genius","examprep.mocks_per_month":None,"ai.hints_per_day":500,"price_lock_months":12},40,900000),
 ("bulk.family","bulk_plan","pro","Family",2,2,"account",{"children":2,"learner_tier":"pro","parent_reports":True},50,750000),
 ("bulk.family_plus","bulk_plan","pro","Family Plus",3,5,"account",{"children_min":3,"children_max":5,"learner_tier":"pro","live_clubs":True,"tutor_review_credits":2},60,1250000),
 ("bulk.teacher_pro","bulk_plan",None,"Teacher Pro",None,None,"educator",{"ednet":"pro","ai.drafts_per_day":100},70,500000),
 ("seat.school","seat_license",None,"School",None,None,"learner",{"learner_tier":"pro","ednet_for_teachers":True,"school_dashboard":True},80,350000)]
s=head("reference/price_book.sql","Products and NGN price book (client decision 2026-11-18)","0.9")
s+="-- Individual: Pro ₦4,500 · Elite ₦6,500 · Genius ₦9,000 per learner/month. Bulk: Family (2) ₦7,500 · Family Plus (3–5) ₦12,500 · Teacher Pro ₦5,000 per month · School ₦3,500 per learner/year.\n-- 6 months = 6 × monthly − 10%; 12 months = 12 × monthly − 20%. Amounts in kobo.\n\n"
s+=upsert("cat_products",["id","code","kind","tier","name","min_learners","max_learners","features","sort_order","active"],
   [(U("product:"+c),c,k,t,n,mi,ma,json.dumps(f),so,True) for c,k,t,n,mi,ma,unit,f,so,amt in prods],["kind","tier","name","min_learners","max_learners","features","sort_order","active"])
prices=[]
for c,k,t,n,mi,ma,unit,f,so,amt in prods:
    if c=="seat.school":
        prices.append((U(f"price:{c}:year:1"),U("product:"+c),"NG","NGN",amt,"year",1,unit,0,"2026-11-18 00:00:00")); continue
    prices.append((U(f"price:{c}:month:1"),U("product:"+c),"NG","NGN",amt,"month",1,unit,0,"2026-11-18 00:00:00"))
    if amt>0:
        prices.append((U(f"price:{c}:month:6"),U("product:"+c),"NG","NGN",amt*6*9//10,"month",6,unit,1000,"2026-11-18 00:00:00"))
        prices.append((U(f"price:{c}:month:12"),U("product:"+c),"NG","NGN",amt*12*8//10,"month",12,unit,2000,"2026-11-18 00:00:00"))
s+="\n"+upsert("cat_prices",["id","product_id","region_code","currency","amount_minor","billing_interval","interval_count","unit","discount_bps","active_from"],prices,["amount_minor","unit","discount_bps"])
W(R+"price_book.sql",s)
# frameworks
W(R+"frameworks.sql",head("reference/frameworks.sql","Curriculum frameworks (Nigeria first)","0.4")+upsert("cur_frameworks",["code","name","country","active"],[
 ("NG-NERDC","Nigeria — NERDC Basic and Senior Secondary curriculum","NG",True),("UK-NC","England — National Curriculum","GB",False),
 ("CIE","Cambridge International (IGCSE, A-Level)","GB",True),("GH-NACCA","Ghana — NaCCA standards-based curriculum","GH",False),
 ("KE-CBC","Kenya — Competency-Based Curriculum","KE",False),("US-CCSS","United States — Common Core","US",False)],["name","active"]))
# levels and subjects
NAMES={"english-language":"English Language","basic-science-technology":"Basic Science and Technology","literature-in-english":"Literature in English",
 "computer-studies":"Computer Studies","computer-science":"Computer Science","agricultural-science":"Agricultural Science","civic-education":"Civic Education",
 "english-literature":"English Literature","further-mathematics":"Further Mathematics","verbal-reasoning":"Verbal Reasoning","quantitative-reasoning":"Quantitative Reasoning"}
SUM={"elementary":"Strong foundations in reading, numbers and science, with read-aloud and short daily sessions.",
 "middle-school":"Confident mastery of the JSS curriculum and BECE preparation.",
 "high-school":"SSS subjects with exam preparation for WAEC, NECO, JAMB, IGCSE and SAT.",
 "a-level":"AS and A2 subjects for university entry at home and abroad."}
AGE={"elementary":(5,11),"middle-school":(11,14),"high-school":(14,18),"a-level":(16,18)}
s=head("reference/studymate_levels.sql","StudyMate levels and subjects","1.1")
s+=upsert("cur_levels",["code","name","classes","ages","min_age","max_age","summary","sort_order"],
  [(sl,t,c,a,AGE[sl][0],AGE[sl][1],SUM[sl],i) for i,(sl,t,c,a,subs) in enumerate(sc.STUDYMATE_LEVELS,1)],["name","classes","ages","min_age","max_age","summary","sort_order"])
rows=[]
for sl,t,c,a,subs in sc.STUDYMATE_LEVELS:
    for i,x in enumerate(subs,1): rows.append((sl,x,NAMES.get(x,x.replace("-"," ").title()),i,True))
s+="\n"+upsert("cur_subjects",["level_code","code","name","sort_order","active"],rows,["name","sort_order","active"])
W(R+"studymate_levels.sql",s)
# courses
CAT={"scratch":"coding","python":"coding","java":"coding","web-design":"coding","app-design":"design","graphics-design":"design","media-production":"media",
 "computer-literacy":"digital-skills","digital-marketing":"business","data-analysis":"data","project-management":"business","business-development":"business",
 "mobile-app-development":"coding","game-development":"coding","iot-and-robotics":"hardware","networking":"infrastructure","business-intelligence":"data",
 "data-science":"data","ai-engineering":"data","cloud-computing":"infrastructure","cybersecurity":"infrastructure","sysadmin":"infrastructure","web3":"coding"}
rows=[]
for i,(slug,title,lo,hi,tier) in enumerate(sc.TECHKIDS_COURSES,1):
    weeks,rt,outs,mods,projs=TK[slug]
    summ=outs[0].rstrip(".")+"; "+outs[1][0].lower()+outs[1][1:].rstrip(".")+"."
    rows.append((U("course:"+slug),slug,title,summ,CAT[slug],tier,sc.TECHKIDS_LEVELS[slug],lo,hi,weeks,rt,"published",i*10))
W(R+"tk_courses.sql",head("reference/tk_courses.sql","TechKids courses (23; tiers and levels set by the client 16 Dec 2026, ages proposed)","1.3")+
  upsert("tk_courses",["id","slug","title","summary","category","tier","level","min_age","max_age","duration_weeks","runtime","status","sort_order"],rows,
   ["title","summary","category","tier","level","min_age","max_age","duration_weeks","runtime","status","sort_order"]))
# exams
EXD={"common-entrance":("National Common Entrance Examination (NCEE)","Primary 6 leavers","Objective (multiple choice)",False),
 "bece":("Basic Education Certificate Examination","JSS 3 candidates","Objective + theory",False),
 "waec-wassce":("West African Senior School Certificate Examination","SSS 3 candidates","Objective + theory (+ practicals)",False),
 "neco-ssce":("NECO Senior School Certificate Examination","SSS 3 candidates","Objective + theory (+ practicals)",False),
 "jamb-utme":("Unified Tertiary Matriculation Examination","University applicants","Computer-based test (CBT)",True),
 "post-utme":("University post-UTME screening","UTME candidates","Usually computer-based (varies by university)",True),
 "igcse":("Cambridge IGCSE / GCSE","Ages 14–16","Written papers and practicals",False),
 "a-level":("Cambridge International / UK A-Level","Ages 16–18","AS and A2 papers and practicals",False),
 "sat":("SAT","Applicants to US universities","Digital, adaptive",True)}
W(R+"exams.sql",head("reference/exams.sql","ExamPrep exams (verify current formats with each exam body)","2.1")+
  upsert("ep_exams",["code","name","full_name","level_code","candidates","format","is_cbt","sort_order","active"],
   [(c,t,EXD[c][0],l,EXD[c][1],EXD[c][2],EXD[c][3],i*10,True) for i,(c,t,l) in enumerate(sc.EXAMS,1)],["name","full_name","level_code","candidates","format","is_cbt","sort_order","active"]))
# resource categories
W(R+"resource_categories.sql",head("reference/resource_categories.sql","Resource Hub categories","0.6")+upsert("rs_categories",["code","name","kind","summary","sort_order"],[
 ("ebooks","eBooks and storybooks","ebook","Readers, storybooks and revision guides with read-aloud.",10),
 ("eworkbooks","eWorkbooks","eworkbook","Practice workbooks matched to StudyMate levels.",20),
 ("software","Software","software","Learning and creative software for coding, design and office skills.",30),
 ("edtools","Ed-tools","edtool","Tools for learners, parents and teachers: planners, maths and science tools.",40),
 ("kits","Kits and devices","kit","Robotics and IoT kits for TechKids projects.",50)],["name","kind","summary","sort_order"]))
# demo samples
D="database/seeds/demo/"
s=("-- IQSkool — DEMO Resource Hub items (local and staging only; never production)\n--\n-- File:    database/seeds/demo/resource_hub_samples.sql\n-- Step:    0.6 demo data so the public catalogue can be tested\n-- Load with: php scripts/db-seed.php --demo\n\n")
s+=upsert("rs_affiliate_partners",["id","name","programme","website","commission_bps","cookie_days","payout_terms","status"],
  [(U("partner:demo"),"Example Partner (demo)","Demo affiliate programme","https://example.com",1000,30,"Monthly, net 30 (demo)","active")],["name","status"])
# Own items are one-off purchases (PL-074): price_minor is the one-off price (sample prices, demo only). Each one matches a
# sample card on /resource-hub (lang/en/marketing.php resources.samples, by slug) so that card shows Add to cart.
items=[("sample-times-tables-adventure","ebooks","own","Sample: Times Tables Adventure","An illustrated read-along eBook that turns times tables into a market-day adventure.","IQSkool",'["elementary"]','["mathematics"]',6,9,"learner","epub","pro",200000,"NGN",None,None,"published",10),
 ("sample-phonics-fun","ebooks","own","Sample: Phonics Fun — Sounds and Stories","Read-aloud phonics stories with sound-by-sound highlighting.","IQSkool",'["early-years"]','["english"]',4,6,"learner","epub",None,180000,"NGN",None,None,"published",11),
 ("sample-common-entrance-guide","ebooks","own","Sample: Common Entrance Revision Guide","Maths, English and verbal reasoning revision with timed practice papers.","IQSkool",'["elementary"]','["mathematics","english"]',9,11,"learner","pdf",None,350000,"NGN",None,None,"published",12),
 ("sample-jss1-maths-workbook","eworkbooks","own","Sample: JSS 1 Mathematics eWorkbook","Term-by-term practice with worked solutions, matched to StudyMate Middle School.","IQSkool",'["middle-school"]','["mathematics"]',10,13,"learner","pdf",None,150000,"NGN",None,None,"published",20),
 ("sample-number-sense-workbook","eworkbooks","own","Sample: Number Sense Workbook — Level 1","Counting, place value and number bonds to fill in on screen or print.","IQSkool",'["elementary"]','["mathematics"]',6,8,"learner","pdf",None,150000,"NGN",None,None,"published",21),
 ("sample-comprehension-builder","eworkbooks","own","Sample: Comprehension Builder","Short passages with questions that build reading for meaning.","IQSkool",'["elementary"]','["english"]',8,11,"learner","pdf",None,200000,"NGN",None,None,"published",22),
 ("sample-waec-maths-pack","eworkbooks","own","Sample: WAEC Maths Practice Pack","Topic drills and past-question style papers with marking guides.","IQSkool",'["high-school"]','["mathematics"]',14,18,"learner","pdf",None,300000,"NGN",None,None,"published",23),
 ("sample-study-planner","edtools","own","Sample: IQSkool Study Planner","Plan study weeks around school, exams and rest.","IQSkool",'[]','[]',9,18,"learner","web_app",None,250000,"NGN",None,None,"published",30),
 ("sample-lesson-planner","edtools","own","Sample: IQSkool Lesson Planner","Plan lessons by framework, class and week; part of EdNet for teachers.","IQSkool",'[]','[]',18,18,"teacher","web_app","pro",500000,"NGN",None,None,"published",31),
 ("sample-offline-reader","software","own","Sample: IQSkool Offline Reader","Read downloaded eBooks and eWorkbooks without data, on Android and Windows.","IQSkool",'[]','[]',5,18,"learner","download",None,400000,"NGN",None,None,"published",35),
 ("sample-partner-coding-kit","kits","affiliate","Sample: Partner coding robot kit","A demo affiliate listing to test disclosures and adult-only links.","Example Partner (demo)",'["middle-school","high-school"]','["computer-studies"]',10,18,"parent","physical",None,None,None,U("partner:demo"),"https://example.com/?ref=iqskool-demo","published",40)]
s+="\n"+upsert("rs_items",["id","slug","category_code","ownership","title","summary","creator","levels","subjects","min_age","max_age","audience","format","included_in_tier","price_minor","currency","affiliate_partner_id","affiliate_url","status","sort_order"],
  [(U("item:"+it[0]),)+it[:16]+(it[16],it[17],it[18]) for it in [(x[0],x[1],x[2],x[3],x[4],x[5],x[6],x[7],x[8],x[9],x[10],x[11],x[12],x[13],x[14],x[15],x[16],x[17],x[18]) for x in items]],
  ["title","summary","audience","format","included_in_tier","price_minor","currency","status","sort_order"])
W(D+"resource_hub_samples.sql",s)
print("seeds written")
