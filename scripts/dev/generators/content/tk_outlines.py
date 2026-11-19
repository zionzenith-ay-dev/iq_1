"""Outline course.json for every TechKids course without full lessons yet: module titles (README order) with a
description and time estimate, plus what arrives later (lessons, guided exercises and labs, module quiz, projects)."""
import json, os, re
from common import ROOT, slug
from module_summaries import MODULES

COMING = ['Short lessons for each module', 'Guided exercises and labs with automatic checks', 'Module quiz and badge', 'Projects with rubric review']

n = 0
for course, sums in MODULES.items():
    readme = open(f'{ROOT}/content/techkids/{course}/README.md').read()
    block = readme.split('## Modules', 1)[1].split('Each module', 1)[0]
    titles = [re.sub(r'^\d+\.\s*', '', l).strip() for l in block.splitlines() if re.match(r'^\d+\.', l)]
    assert len(titles) == len(sums), (course, len(titles), len(sums))
    title = re.search(r'^# TechKids course: (.+)$', readme, re.M).group(1).strip()
    d = {'slug': course, 'title': title, 'status': 'outline', 'coming_later': COMING,
         'modules': [{'code': slug(t), 'title': t, 'summary': s, 'minutes': 40} for t, s in zip(titles, sums)]}
    path = f'{ROOT}/content/techkids/{course}/course.json'
    assert not os.path.exists(path) or json.load(open(path)).get('status') == 'outline', path
    with open(path, 'w') as f:
        json.dump(d, f, ensure_ascii=False, indent=2)
        f.write('\n')
    n += 1
print('outline courses', n)
