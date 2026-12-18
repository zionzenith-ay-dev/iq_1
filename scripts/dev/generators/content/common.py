import json, os, re

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '../../../..'))


def slug(s):
    return re.sub(r'[^a-z0-9]+', '-', s.lower().replace('₦', 'naira')).strip('-')[:48]


def Q(q, options, answer, hint, explain):
    assert 0 <= answer < len(options) and len(options) == 4, q
    return {'q': q, 'options': options, 'answer': answer, 'hint': hint, 'explain': explain}


def T(title, summary, minutes, intro, sections, example, key_points, practice):
    assert len(practice) >= 5, title
    return {
        'code': slug(title), 'title': title, 'summary': summary, 'minutes': minutes,
        'lesson': {
            'intro': intro,
            'sections': [{'heading': h, 'body': b if isinstance(b, list) else [b]} for h, b in sections],
            'example': {'question': example[0], 'steps': example[1], 'answer': example[2]},
            'key_points': key_points,
        },
        'practice': practice,
    }


FULL_COMING = ['Labs and simulations where useful', 'End-of-topic quiz (8–10 items)', 'More practice items (40+ per topic) and spaced review']


def write_subject(level, subject, title, summary, outcomes, exams, topics, status='full', note='', coming=None):
    d = {'level': level, 'subject': subject, 'title': title, 'status': status, 'summary': summary,
         'outcomes': outcomes, 'exams': exams, 'coming_later': coming if coming is not None else FULL_COMING, 'topics': topics}
    if note:
        d['note'] = note
    path = f'{ROOT}/content/studymate/{level}/{subject}/subject.json'
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, 'w') as f:
        json.dump(d, f, ensure_ascii=False, indent=2)
        f.write('\n')
    return path


def write_course(slug_, title, modules):
    for m in modules:
        assert len(m['quiz']) >= 3, m['title']
        for q in m['quiz']:
            assert 0 <= q['answer'] < len(q['options']), q
    from module_summaries import FULL
    assert len(FULL[slug_]) == len(modules), slug_
    for m, summary in zip(modules, FULL[slug_]):
        m['summary'] = summary
    d = {'slug': slug_, 'title': title, 'status': 'full',
         'coming_later': ['Interactive labs in the browser with automatic checks', 'Projects with rubric review and portfolio', 'Verifiable course certificate'],
         'modules': modules}
    path = f'{ROOT}/content/techkids/{slug_}/course.json'
    with open(path, 'w') as f:
        json.dump(d, f, ensure_ascii=False, indent=2)
        f.write('\n')
    return path


def M(title, minutes, lessons, challenge, quiz):
    """TechKids module. lessons: [(heading, [paras], code_or_None)], challenge: (title, [steps], check)."""
    return {
        'code': slug(title), 'title': title, 'minutes': minutes,
        'lessons': [{'heading': l[0], 'body': l[1], **({'code': l[2]} if len(l) > 2 and l[2] else {})} for l in lessons],
        'challenge': {'title': challenge[0], 'steps': challenge[1], 'check': challenge[2]},
        'quiz': [{'q': q, 'options': o, 'answer': a, 'explain': e} for q, o, a, e in quiz],
    }
