"""Outline subject.json for every subject that has no full content yet: enough to choose and subscribe.
Topics come from each README (teaching order); summary, outcomes and exams are written here."""
import re
from common import *
from topic_summaries import TOPICS

MINUTES = {'elementary': 20, 'middle-school': 25, 'high-school': 30, 'a-level': 40}
COMING = ['Lessons with worked examples and read-aloud', 'Practice: 40+ items per topic with hints and worked solutions',
          'Labs and simulations where useful', 'End-of-topic quiz (8–10 items)']

INFO = {
 'elementary/basic-science-technology': ('Basic Science and Technology',
   'Living things, plants and animals, the body and health, materials, energy, weather, simple machines and first computer skills for Primary 1–6, taught through things children see every day.',
   ['Sort living and non-living things and describe plants, animals and the human body', 'Describe materials, energy, light, sound and simple machines', 'Use a computer safely for simple tasks'], ['Common Entrance']),
 'elementary/quantitative-reasoning': ('Quantitative Reasoning',
   'Number patterns, missing numbers, analogies and shape puzzles — the reasoning skills tested in Common Entrance and school placement tests.',
   ['Spot and continue number and shape patterns', 'Find missing numbers and solve number analogies', 'Work through timed reasoning puzzles accurately'], ['Common Entrance', 'School placement tests']),
 'elementary/social-studies': ('Social Studies',
   'Family and community, culture and festivals, Nigeria’s states and symbols, rights and responsibilities, transport and safety for Primary 1–6.',
   ['Describe the family, community and Nigeria’s cultures and festivals', 'Name Nigeria’s states, capital and national symbols', 'Explain rights, responsibilities and how to stay safe'], ['Common Entrance']),
 'elementary/verbal-reasoning': ('Verbal Reasoning',
   'Word analogies, odd one out, codes, synonyms, sentence completion and letter sequences — practice for Common Entrance and school placement tests.',
   ['Solve word analogies and odd-one-out questions', 'Crack letter and word codes and sequences', 'Build vocabulary for sentence completion'], ['Common Entrance', 'School placement tests']),
 'middle-school/basic-technology': ('Basic Technology',
   'Workshop safety, materials, technical drawing, tools and machines, electricity and maintenance for JSS 1–3.',
   ['Work safely in a workshop and choose materials for a job', 'Read and draw simple technical drawings', 'Explain basic electricity and how to maintain tools and machines'], ['BECE (JSCE)']),
 'middle-school/business-studies': ('Business Studies',
   'Commerce, office practice, book-keeping, keyboarding, consumer education and entrepreneurship for JSS 1–3.',
   ['Explain trade, commerce and how an office works', 'Keep simple books of account', 'Plan a small business idea and act as an informed consumer'], ['BECE (JSCE)']),
 'middle-school/computer-studies': ('Computer Studies',
   'Computer parts, operating systems, word processing, spreadsheets, internet safety and first programming for JSS 1–3.',
   ['Name computer parts and use an operating system', 'Create documents and spreadsheets', 'Use the internet safely and write first simple programs'], ['BECE (JSCE)']),
 'middle-school/english-language': ('English Language',
   'Comprehension and summary, grammar, vocabulary, essays and letters, oral English and literature for JSS 1–3.',
   ['Read for meaning and summarise passages', 'Use grammar and vocabulary accurately in writing', 'Write essays and letters and pronounce English sounds and stress correctly'], ['BECE (JSCE)']),
 'middle-school/french': ('French',
   'Greetings, numbers and time, family and school, daily routines, food and shopping, and simple writing in French for JSS 1–3.',
   ['Greet, introduce yourself and talk about family and school', 'Use numbers, time and everyday vocabulary', 'Write short messages and descriptions in French'], ['BECE (JSCE)']),
 'middle-school/social-studies': ('Social Studies',
   'Social environment, culture, citizenship and government, social issues, economic activities and national unity for JSS 1–3.',
   ['Describe culture, socialisation and the social environment', 'Explain citizenship, government and national unity', 'Discuss social issues and economic activities in Nigeria'], ['BECE (JSCE)']),
 'high-school/accounting': ('Financial Accounting',
   'Book-keeping, ledgers and the trial balance, final accounts, control and partnership accounts and public-sector accounting for SSS 1–3.',
   ['Record transactions in books of original entry and ledgers', 'Prepare a trial balance and final accounts', 'Prepare control and partnership accounts'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/agricultural-science': ('Agricultural Science',
   'Agricultural ecology, soil science, crops, animals, farm mechanisation and agricultural economics for SSS 1–3.',
   ['Explain soils, ecology and crop and animal production', 'Describe farm machines and their care', 'Apply basic agricultural economics to farm decisions'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/biology': ('Biology',
   'Cells, classification, nutrition, transport, reproduction, genetics and ecology with practical biology for SSS 1–3.',
   ['Explain cell structure, nutrition, transport and respiration', 'Describe reproduction, genetics and evolution', 'Interpret ecological data and answer practical questions'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/chemistry': ('Chemistry',
   'Matter, atomic structure and bonding, stoichiometry, acids and salts, redox, rates and equilibrium and organic chemistry for SSS 1–3.',
   ['Explain atomic structure and bonding', 'Solve mole and stoichiometry calculations', 'Describe acids, redox, rates, equilibrium and organic reactions'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/civic-education': ('Civic Education',
   'Values and citizenship, human rights, rule of law, democracy, national consciousness and social issues for SSS 1–3.',
   ['Explain citizenship, values and human rights', 'Describe the rule of law and democracy in Nigeria', 'Discuss drug abuse and other social issues'], ['WAEC (WASSCE)', 'NECO']),
 'high-school/computer-science': ('Computer Science',
   'Computer systems, data representation, algorithms, Python programming, databases, networks and ethics for SSS 1–3.',
   ['Explain computer systems and data representation', 'Write algorithms, flowcharts and Python programs', 'Describe databases, networks and computer ethics'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/economics': ('Economics',
   'Basic concepts, demand and supply, production, markets, money and banking, national income, public finance and trade for SSS 1–3.',
   ['Use demand and supply to explain prices', 'Compare market structures and production costs', 'Explain money, banking, national income, public finance and trade'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/english-language': ('English Language',
   'Comprehension, summary, essay writing, lexis and structure, oral English and register for SSS 1–3 — the core paper for every exam.',
   ['Answer comprehension and summary questions precisely', 'Write argumentative, narrative and formal essays and letters', 'Master lexis, structure and oral English'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/further-mathematics': ('Further Mathematics',
   'Sets and logic, functions, polynomials, matrices, vectors, calculus, mechanics and probability distributions for SSS 1–3.',
   ['Work with functions, polynomials, matrices and vectors', 'Differentiate and integrate and apply calculus', 'Solve statics, dynamics and probability problems'], ['WAEC (WASSCE)', 'NECO']),
 'high-school/geography': ('Geography',
   'Map reading, physical geography, climate and vegetation, population, economic geography and the geography of Nigeria and Africa for SSS 1–3.',
   ['Read and interpret topographic maps', 'Explain landforms, climate and vegetation', 'Describe population and economic activities in Nigeria and Africa'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/government': ('Government',
   'Concepts of government, constitutions, arms of government, parties and elections, Nigerian political history and international organisations for SSS 1–3.',
   ['Explain the basic concepts and arms of government', 'Trace Nigeria’s constitutional and political history', 'Describe elections, parties and international organisations'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/literature-in-english': ('Literature in English',
   'Prose, drama, poetry, literary terms, the current set texts and essay technique for SSS 1–3.',
   ['Analyse prose, drama and poetry', 'Use literary terms accurately', 'Write well-structured essays on the set texts'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/mathematics': ('Mathematics',
   'Number, indices and logarithms, algebra, sequences, coordinate geometry, trigonometry, mensuration, statistics and an introduction to vectors and calculus for SSS 1–3.',
   ['Solve equations, quadratics and inequalities', 'Apply trigonometry, coordinate geometry and mensuration', 'Analyse data and probability and use basic calculus'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'high-school/physics': ('Physics',
   'Measurement, motion and forces, energy and power, heat, waves, electricity and magnetism and modern physics for SSS 1–3.',
   ['Apply the equations of motion and Newton’s laws', 'Explain heat, waves, light and sound', 'Solve electricity, magnetism and modern physics problems'], ['WAEC (WASSCE)', 'NECO', 'JAMB (UTME)']),
 'a-level/biology': ('Biology',
   'Biological molecules, cells, exchange and transport, genetics and evolution, energy transfers and ecology, with required practicals (AS and A2).',
   ['Explain molecules, cells and exchange at A-Level depth', 'Apply genetics, evolution and energy transfers', 'Plan and analyse required practicals'], ['A-Level (Cambridge, Pearson Edexcel)', 'JUPEB', 'IJMB']),
 'a-level/chemistry': ('Chemistry',
   'Physical, inorganic and organic chemistry, analysis and spectroscopy and practical skills (AS and A2).',
   ['Solve physical-chemistry calculations', 'Explain inorganic trends and organic mechanisms', 'Interpret spectra and practical results'], ['A-Level (Cambridge, Pearson Edexcel)', 'JUPEB', 'IJMB']),
 'a-level/computer-science': ('Computer Science',
   'Programming, data structures and algorithms, computer systems, networks, databases, theory of computation and the project (AS and A2).',
   ['Design and code solutions with appropriate data structures', 'Explain systems, networks and databases', 'Reason about computation and deliver a project'], ['A-Level (Cambridge, AQA)']),
 'a-level/economics': ('Economics',
   'Microeconomics, market failure, macroeconomics, international and development economics (AS and A2).',
   ['Analyse markets and market failure with diagrams', 'Evaluate macroeconomic policy', 'Discuss international trade and development'], ['A-Level (Cambridge, Pearson Edexcel)', 'JUPEB', 'IJMB']),
 'a-level/english-literature': ('English Literature',
   'Drama, poetry, prose, unseen texts, literary criticism and coursework (AS and A2).',
   ['Analyse drama, poetry and prose closely', 'Respond to unseen texts and critical views', 'Plan and write coursework essays'], ['A-Level (Cambridge, Pearson Edexcel)', 'JUPEB']),
 'a-level/further-mathematics': ('Further Mathematics',
   'Complex numbers, matrices, further calculus, differential equations and further statistics and mechanics (AS and A2).',
   ['Work with complex numbers and matrices', 'Solve differential equations', 'Apply further statistics and mechanics'], ['A-Level (Cambridge, Pearson Edexcel)']),
 'a-level/mathematics': ('Mathematics',
   'Pure mathematics (algebra, functions, calculus, trigonometry, series), statistics and mechanics (AS and A2).',
   ['Master algebra, functions, calculus and trigonometry', 'Apply statistics to real data', 'Model forces and motion in mechanics'], ['A-Level (Cambridge, Pearson Edexcel)', 'JUPEB', 'IJMB']),
 'a-level/physics': ('Physics',
   'Mechanics, materials, waves, electricity, fields and nuclear and particle physics, with practical skills (AS and A2).',
   ['Solve mechanics, materials and wave problems', 'Explain electric, gravitational and magnetic fields', 'Describe nuclear and particle physics and analyse practicals'], ['A-Level (Cambridge, Pearson Edexcel)', 'JUPEB', 'IJMB']),
}

NOTE = 'Topic outline, outcomes and exam coverage are ready. Full lessons and practice are being written and appear here topic by topic as they are published; subscribers get each one as soon as it is live.'

n = 0
for key, (title, summary, outcomes, exams) in INFO.items():
    level, subject = key.split('/')
    readme = open(f'{ROOT}/content/studymate/{level}/{subject}/README.md').read()
    block = readme.split('## Topics', 1)[1].split('## Per', 1)[0]
    titles = [re.sub(r'^\d+\.\s*', '', l).strip() for l in block.splitlines() if re.match(r'^\d+\.', l)]
    assert titles, key
    sums = TOPICS[key]
    assert len(sums) == len(titles), (key, len(sums), len(titles))
    topics = [{'code': slug(t), 'title': t, 'summary': d, 'minutes': MINUTES[level]} for t, d in zip(titles, sums)]
    write_subject(level, subject, title, summary, outcomes, exams, topics, status='outline', note=NOTE, coming=COMING)
    n += 1
print('outlines', n)
