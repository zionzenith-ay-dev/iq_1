#!/usr/bin/env python3
"""IQSkool — merge extra StudyMate practice and end-of-topic quiz questions into content/studymate/**/subject.json.

Source files: scripts/dev/generators/sm_more/<level>/<subject>.txt, one block per topic:

    # <topic-code>
    P question | correct answer | wrong ~ wrong ~ wrong | hint | explanation
    Q question | correct answer | wrong ~ wrong ~ wrong | explanation

P lines are extra practice (appended after the topic's first 5 questions), Q lines the end-of-topic quiz (no hint is
shown, so none is written). The correct answer is moved to a fixed position chosen from the question text, so answers
are spread over A–D and a re-run gives the same file. Re-running is safe: practice is rebuilt as the first 5 questions
plus the P lines, and the quiz is replaced.

Usage (repository root):  python3 scripts/dev/generators/sm_more.py [level/subject ...]   then  composer content
"""
import glob
import hashlib
import json
import os
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..', '..'))
SRC = os.path.join(ROOT, 'scripts', 'dev', 'generators', 'sm_more')
BASE_PRACTICE = 5


def item(line, kind, where):
    parts = [p.strip() for p in line.split(' | ')]
    want = 5 if kind == 'P' else 4
    if len(parts) != want:
        raise SystemExit(f'{where}: expected {want} fields separated by " | ", got {len(parts)}: {line[:80]}')
    q, correct, wrongs = parts[0], parts[1], [w.strip() for w in parts[2].split(' ~ ') if w.strip()]
    hint, explain = (parts[3], parts[4]) if kind == 'P' else ('', parts[3])
    options = wrongs[:]
    if not 1 <= len(options) <= 3 or correct in options or len(set(options)) != len(options):
        raise SystemExit(f'{where}: needs 1–3 different wrong answers, none equal to the correct one: {line[:80]}')
    pos = int(hashlib.sha256(q.encode()).hexdigest(), 16) % (len(options) + 1)
    options.insert(pos, correct)
    out = {'q': q, 'options': options, 'answer': pos, 'hint': hint, 'explain': explain}
    return out


def parse(path):
    topics, cur = {}, None
    for n, raw in enumerate(open(path, encoding='utf-8'), 1):
        line = raw.strip()
        if not line:
            continue
        where = f'{os.path.relpath(path, ROOT)}:{n}'
        if line.startswith('# '):
            cur = line[2:].strip()
            if cur in topics:
                raise SystemExit(f'{where}: topic {cur} appears twice')
            topics[cur] = {'P': [], 'Q': []}
        elif line[:2] in ('P ', 'Q ') and cur:
            topics[cur][line[0]].append(item(line[2:], line[0], where))
        else:
            raise SystemExit(f'{where}: expected "# topic", "P …" or "Q …"')
    return topics


def apply(rel):
    src = os.path.join(SRC, rel + '.txt')
    dst = os.path.join(ROOT, 'content', 'studymate', rel, 'subject.json')
    data = json.load(open(dst, encoding='utf-8'))
    extra = parse(src)
    codes = {t['code'] for t in data['topics']}
    unknown = set(extra) - codes
    if unknown:
        raise SystemExit(f'{rel}: unknown topic codes {sorted(unknown)}')
    problems = []
    for t in data['topics']:
        if t['code'] not in extra:
            continue
        t['practice'] = t['practice'][:BASE_PRACTICE] + extra[t['code']]['P']
        if extra[t['code']]['Q']:
            t['quiz'] = extra[t['code']]['Q']
        stems = [q['q'].strip().lower() for q in t['practice'] + t.get('quiz', [])]
        if len(stems) != len(set(stems)):
            for d in sorted({s for s in stems if stems.count(s) > 1}):
                problems.append(f'{rel}/{t["code"]}: repeated question: {d[:90]}')
    if problems:
        raise SystemExit('\n'.join(problems))
    if all(len(t.get('quiz', [])) >= 8 for t in data['topics']):
        data['coming_later'] = [c for c in data.get('coming_later', []) if 'end-of-topic quiz' not in c.lower()]
    with open(dst, 'w', encoding='utf-8') as fh:
        fh.write(json.dumps(data, indent=2, ensure_ascii=False) + '\n')
    p = sum(len(v['P']) for v in extra.values())
    q = sum(len(v['Q']) for v in extra.values())
    print(f'{rel}: {len(extra)} topics, +{p} practice, {q} quiz')


if __name__ == '__main__':
    rels = sys.argv[1:] or sorted(os.path.relpath(f, SRC)[:-4] for f in glob.glob(os.path.join(SRC, '*', '*.txt')))
    for r in rels:
        apply(r)
