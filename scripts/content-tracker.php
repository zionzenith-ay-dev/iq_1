<?php
/**
 * IQSkool — content tracker: every learning module with its current content titles and how complete each one is.
 * Reads content/ and the reference seeds only (no database), so the same output comes from any machine.
 *
 * Usage: php scripts/content-tracker.php            writes docs/content-tracker.md
 *        php scripts/content-tracker.php --check    exit 1 if the file is out of date (CI)
 *        composer content
 * Spec: docs/content-guide.md · docs/functionality-summary.md (counts only; this file lists every title)
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);

const EDNET_FOR = ['childrens-homes' => "Children's homes", 'ed-management' => 'Teachers', 'ed-productivity' => 'Teachers', 'management' => 'Managers',
                   'parenting' => 'Parents', 'school-leadership' => 'School leaders', 'special-needs' => 'Teachers and carers (SEN)'];
const MARK = ['complete' => '✅ Complete', 'partial' => '🟡 Partial', 'described' => '📝 Described', 'outline' => '📄 Outline'];

$json = fn (string $f): array => json_decode((string) file_get_contents($f), true, 64, JSON_THROW_ON_ERROR);
$cell = fn (string $s): string => str_replace(['|', "\n"], ['\\|', ' '], trim($s));
$row = fn (array $c): string => '| ' . implode(' | ', array_map('strval', $c)) . ' |';
$pct = fn (int $a, int $b): string => $b === 0 ? '—' : (string) round(100 * $a / $b) . '%';
$bar = function (int $a, int $b): string {
    $n = $b === 0 ? 0 : (int) round(10 * $a / $b);
    return str_repeat('█', $n) . str_repeat('░', 10 - $n);
};
$level = fn (string $s): string => ['elementary' => 'Elementary', 'middle-school' => 'Middle School', 'high-school' => 'High School', 'a-level' => 'A-Level'][$s] ?? $s;
$tally = fn (): array => ['complete' => 0, 'partial' => 0, 'described' => 0, 'outline' => 0];
/** Overall status of a unit (subject, course) from its parts. */
$overall = function (array $t): string {
    $n = array_sum($t);
    if ($n > 0 && $t['complete'] === $n) {
        return 'complete';
    }
    if ($t['complete'] + $t['partial'] > 0) {
        return 'partial';
    }
    return $t['described'] > 0 ? 'described' : 'outline';
};
$readmeTitle = function (string $file, string $strip): string {
    $first = strtok((string) file_get_contents($file), "\n");
    return trim(str_replace($strip, '', ltrim((string) $first, '# ')));
};
$readmeField = function (string $file, string $field): string {
    return preg_match('/^\| ' . preg_quote($field, '/') . ' \| (.+?) \|$/m', (string) file_get_contents($file), $m) ? $m[1] : '—';
};

/* ------------------------------------------------------------------ StudyMate ---------------------------------- */
$smLevels = ['elementary', 'middle-school', 'high-school', 'a-level'];
$sm = [];
$smTot = $tally();
$smItems = 0;
$smQuiz = 0;
foreach ($smLevels as $lv) {
    foreach (glob("$root/content/studymate/$lv/*/subject.json") ?: [] as $f) {
        $d = $json($f);
        $t = $tally();
        $topics = [];
        $items = 0;
        $quiz = 0;
        foreach ($d['topics'] as $i => $tp) {
            $hasLesson = !empty($tp['lesson']);
            $n = count($tp['practice'] ?? []);
            $nq = count($tp['quiz'] ?? []);
            $quiz += $nq;
            $st = $hasLesson && $n >= 5 ? 'complete' : (($hasLesson || $n > 0) ? 'partial' : (!empty($tp['summary']) ? 'described' : 'outline'));
            $t[$st]++;
            $items += $n;
            $topics[] = [$i + 1, $cell($tp['title']), ($tp['minutes'] ?? '—') . ' min', $hasLesson ? '✅' : '—', $n ?: '—', $nq ?: '—', MARK[$st]];
        }
        foreach ($t as $k => $v) {
            $smTot[$k] += $v;
        }
        $smItems += $items;
        $smQuiz += $quiz;
        $sm[$lv][] = ['title' => $d['title'], 'status' => $overall($t), 't' => $t, 'items' => $items, 'quiz' => $quiz, 'topics' => $topics, 'later' => $d['coming_later'] ?? []];
    }
    usort($sm[$lv], fn ($a, $b) => [$b['t']['complete'], $a['title']] <=> [$a['t']['complete'], $b['title']]);
}

/* ------------------------------------------------------------------ TechKids ----------------------------------- */
$seed = (string) file_get_contents("$root/database/seeds/reference/tk_courses.sql");
preg_match_all("/VALUES \\('[^']+', '([a-z0-9-]+)', '(?:[^']|'')*', '(?:[^']|'')*', '[a-z-]+', '([a-z]+)', (\\d+), (\\d+)/", $seed, $mm, PREG_SET_ORDER);
$tkMeta = [];
foreach ($mm as [, $slug, $tier, $min, $max]) {
    $tkMeta[$slug] = ['tier' => $tier, 'ages' => "{$min}–{$max}"];
}
$tk = [];
$tkTot = $tally();
$tkQuiz = 0;
foreach (glob("$root/content/techkids/*/course.json") ?: [] as $f) {
    $d = $json($f);
    $t = $tally();
    $mods = [];
    $quiz = 0;
    foreach ($d['modules'] as $i => $m) {
        $l = count($m['lessons'] ?? []);
        $ch = !empty($m['challenge']);
        $q = count($m['quiz'] ?? []);
        $st = $l > 0 && $ch && $q > 0 ? 'complete' : (($l + $q > 0 || $ch) ? 'partial' : (!empty($m['summary']) ? 'described' : 'outline'));
        $t[$st]++;
        $quiz += $q;
        $mods[] = [$i + 1, $cell($m['title']), ($m['minutes'] ?? '—') . ' min', $l ?: '—', $ch ? '✅' : '—', $q ?: '—', MARK[$st]];
    }
    foreach ($t as $k => $v) {
        $tkTot[$k] += $v;
    }
    $tkQuiz += $quiz;
    $meta = $tkMeta[$d['slug']] ?? ['tier' => '?', 'ages' => '—'];
    $tk[] = ['title' => $d['title'], 'tier' => $meta['tier'], 'ages' => $meta['ages'], 'status' => $overall($t), 't' => $t, 'quiz' => $quiz, 'mods' => $mods, 'later' => $d['coming_later'] ?? []];
}
$tierOrder = ['pro' => 1, 'elite' => 2, 'genius' => 3];
usort($tk, fn ($a, $b) => [$tierOrder[$a['tier']] ?? 9, $b['t']['complete'], $a['title']] <=> [$tierOrder[$b['tier']] ?? 9, $a['t']['complete'], $b['title']]);

/* ------------------------------------------------------------------ EdNet courses ------------------------------ */
$ed = [];
$edTot = $tally();
$edQuiz = 0;
foreach (glob("$root/content/ednet/cpd/*/course.json") ?: [] as $f) {
    $d = $json($f);
    $t = $tally();
    $mods = [];
    $quiz = 0;
    $published = ($d['status'] ?? '') === 'published';
    foreach ($d['modules'] ?? [] as $i => $m) {
        $q = count($m['quiz'] ?? []);
        $full = !empty($m['key_points']) && !empty($m['activity']) && $q > 0;
        $st = $full && $published ? 'complete' : ($full || $q > 0 ? 'partial' : (!empty($m['summary']) ? 'described' : 'outline'));
        $t[$st]++;
        $quiz += $q;
        $mods[] = [$i + 1, $cell($m['title']), ($m['minutes'] ?? '—') . ' min', !empty($m['key_points']) ? '✅' : '—', !empty($m['activity']) ? '✅' : '—', $q ?: '—', MARK[$st]];
    }
    foreach ($t as $k => $v) {
        $edTot[$k] += $v;
    }
    $edQuiz += $quiz;
    $ed[] = ['title' => $d['title'], 'audience' => EDNET_FOR[$d['category'] ?? ''] ?? ucfirst(str_replace(['_', '-'], ' ', (string) ($d['category'] ?? '—'))),
             'hours' => $d['hours'] ?? '—', 'status' => $mods === [] ? (!empty($d['summary']) ? 'described' : 'outline') : $overall($t), 't' => $t, 'quiz' => $quiz, 'mods' => $mods, 'published' => $published];
}
usort($ed, fn ($a, $b) => [$a['audience'], $a['title']] <=> [$b['audience'], $b['title']]);

/* ------------------------------------------------------------------ Outline-only areas -------------------------- */
$exams = [];
foreach (glob("$root/content/examprep/*/README.md") ?: [] as $f) {
    $exams[] = [$cell($readmeField($f, 'Exam') !== '—' ? $readmeField($f, 'Exam') : $readmeTitle($f, 'ExamPrep: ')), $cell($readmeField($f, 'Format')), $level($readmeField($f, 'StudyMate level')), MARK['outline'], '2.1'];
}
sort($exams);
$gameStep = ['chess' => '2.2', 'qmaths' => '2.2', 'qcode' => '3.3', 'words' => '3.3', 'qlang' => '3.3'];
$games = [];
foreach (glob("$root/content/mindgames/*/README.md") ?: [] as $f) {
    $st = preg_match('/Status: (\w+)/', (string) file_get_contents($f), $m) ? strtolower($m[1]) : 'outline';
    $games[] = [$cell($readmeTitle($f, 'MindGames: ')), MARK[$st] ?? MARK['outline'], $gameStep[basename(dirname($f))] ?? '—'];
}
sort($games);
$other = [];
foreach ([['Olympiad', 'content/olympiad/README.md', '3.1'], ['EdNet teaching resources', 'content/ednet/resources/README.md', '2.4'],
          ['Resource Hub: eBooks', 'content/resource-hub/ebooks/README.md', '2.7'], ['Resource Hub: software', 'content/resource-hub/software/README.md', '2.7'],
          ['Resource Hub: affiliate picks', 'content/resource-hub/affiliates/README.md', '2.7'], ['Curriculum skill graph', 'content/curriculum/skill-graph/README.md', '1.1']] as [$name, $file, $step]) {
    if (is_file("$root/$file")) {
        $other[] = [$name, '`' . $file . '`', MARK['outline'], $step];
    }
}

/* ------------------------------------------------------------------ Write ------------------------------------- */
$smSubjects = array_merge(...array_values($sm));
$count = fn (array $units, string $st): int => count(array_filter($units, fn ($u) => $u['status'] === $st));
$md = [];
$md[] = '# IQSkool — Content Tracker';
$md[] = '';
$md[] = '<!-- GENERATED by scripts/content-tracker.php from content/ and the reference seeds — do not edit by hand. Run `composer content` after adding content; CI checks it. -->';
$md[] = '';
$md[] = '> Every learning module, with the current title of each subject, course, topic and module and how complete it is. Counts only: [functionality-summary.md](./functionality-summary.md). How content is written and reviewed: [content-guide.md](./content-guide.md). Build steps: [a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026).';
$md[] = '';
$md[] = '## How to read this';
$md[] = '';
$md[] = '| Mark | Meaning |';
$md[] = '|---|---|';
$md[] = '| ✅ Complete | Ready for learners in this release. StudyMate topic: a lesson (explanation, worked example, key points) and at least 5 practice questions with hints. TechKids module: lessons, a coding challenge and a quiz. EdNet module: key points, an activity and a quiz, in a published course. |';
$md[] = '| 🟡 Partial | Some of the parts above are written, not all. |';
$md[] = '| 📝 Described | On sale and visible with its title, one-line description, time estimate and price; the lessons and questions are still to write. |';
$md[] = '| 📄 Outline | The structure is approved (a README in `content/`); no titles for learners yet. |';
$md[] = '';
$md[] = '"Complete" is the scope of this release. StudyMate end-of-topic quizzes (8 questions) and 15 practice questions per topic are being added subject by subject — the Quiz column shows which are done. Labs and further practice come later — listed under each subject and course.';
$md[] = '';
$md[] = '## 1. Overview';
$md[] = '';
$md[] = '| Module | Units | ✅ Complete | 🟡 Partial | 📝 Described | 📄 Outline | Parts complete | Progress |';
$md[] = '|---|---|---|---|---|---|---|---|';
$ov = function (string $name, array $units, array $tot, string $part) use ($row, $count, $pct, $bar): string {
    $n = array_sum($tot);
    return $row([$name, count($units), $count($units, 'complete'), $count($units, 'partial'), $count($units, 'described'), $count($units, 'outline'),
                 "{$tot['complete']} of $n $part (" . $pct($tot['complete'], $n) . ')', '`' . $bar($tot['complete'], $n) . '`']);
};
$md[] = $ov('**StudyMate** (subjects)', $smSubjects, $smTot, 'topics');
$md[] = $ov('**TechKids** (courses)', $tk, $tkTot, 'modules');
$md[] = $ov('**EdNet** (courses for adults)', $ed, $edTot, 'modules');   // courses without modules yet count as Outline courses, not parts
$md[] = $row(['**ExamPrep** (exams)', count($exams), 0, 0, 0, count($exams), 'mocks and item bank with step 2.1', '`' . $bar(0, 1) . '`']);
$gp = count(array_filter($games, fn ($g) => $g[1] === MARK['partial']));
$md[] = $row(['**MindGames** (games)', count($games), 0, $gp, 0, count($games) - $gp, "$gp of " . count($games) . ' playable (steps 2.2 and 3.3)', '`' . $bar(0, 1) . '`']);
$md[] = $row(['**Olympiad, resources, skill graph**', count($other), 0, 0, 0, count($other), 'see §6', '`' . $bar(0, 1) . '`']);
$md[] = '';
$md[] = "Practice and quiz questions written: **$smItems** StudyMate practice · **$smQuiz** StudyMate end-of-topic quiz · **$tkQuiz** TechKids quiz · **$edQuiz** EdNet quiz.";
$md[] = '';

$md[] = '## 2. StudyMate';
$md[] = '';
foreach ($smLevels as $lv) {
    $units = $sm[$lv] ?? [];
    $done = array_sum(array_map(fn ($u) => $u['t']['complete'], $units));
    $all = array_sum(array_map(fn ($u) => array_sum($u['t']), $units));
    $md[] = '### ' . $level($lv) . ' — ' . count($units) . ' subjects, ' . "$done of $all topics complete";
    $md[] = '';
    $md[] = '| Subject | Status | Topics | ✅ | 📝 | Practice Qs | Quiz Qs | Progress |';
    $md[] = '|---|---|---|---|---|---|---|---|';
    foreach ($units as $u) {
        $n = array_sum($u['t']);
        $md[] = $row(['**' . $cell($u['title']) . '**', MARK[$u['status']], $n, $u['t']['complete'], $u['t']['described'], $u['items'] ?: '—', $u['quiz'] ?: '—', '`' . $bar($u['t']['complete'], $n) . '` ' . $pct($u['t']['complete'], $n)]);
    }
    $md[] = '';
    foreach ($units as $u) {
        $md[] = '<details><summary><b>' . htmlspecialchars($u['title'], ENT_NOQUOTES) . '</b> (' . $level($lv) . ') — ' . MARK[$u['status']] . ' · ' . count($u['topics']) . ' topics</summary>';
        $md[] = '';
        $md[] = '| # | Topic | Time | Lesson | Practice | Quiz | Status |';
        $md[] = '|---|---|---|---|---|---|---|';
        foreach ($u['topics'] as $tp) {
            $md[] = $row($tp);
        }
        if ($u['later'] !== []) {
            $md[] = '';
            $md[] = '_Coming later:_ ' . $cell(implode(' · ', $u['later']));
        }
        $md[] = '';
        $md[] = '</details>';
        $md[] = '';
    }
}

$md[] = '## 3. TechKids';
$md[] = '';
$md[] = 'Module 1 of every course is free (ADR-019); the full course opens on the plan that reaches its tier.';
$md[] = '';
$md[] = '| Course | Tier | Ages | Status | Modules | ✅ | 📝 | Quiz Qs | Progress |';
$md[] = '|---|---|---|---|---|---|---|---|---|';
foreach ($tk as $c) {
    $n = array_sum($c['t']);
    $md[] = $row(['**' . $cell($c['title']) . '**', ucfirst($c['tier']), $c['ages'], MARK[$c['status']], $n, $c['t']['complete'], $c['t']['described'], $c['quiz'] ?: '—', '`' . $bar($c['t']['complete'], $n) . '` ' . $pct($c['t']['complete'], $n)]);
}
$md[] = '';
foreach ($tk as $c) {
    $md[] = '<details><summary><b>' . htmlspecialchars($c['title'], ENT_NOQUOTES) . '</b> (' . ucfirst($c['tier']) . ') — ' . MARK[$c['status']] . ' · ' . count($c['mods']) . ' modules</summary>';
    $md[] = '';
    $md[] = '| # | Module | Time | Lessons | Challenge | Quiz | Status |';
    $md[] = '|---|---|---|---|---|---|---|';
    foreach ($c['mods'] as $m) {
        $md[] = $row($m);
    }
    if ($c['later'] !== []) {
        $md[] = '';
        $md[] = '_Coming later:_ ' . $cell(implode(' · ', $c['later']));
    }
    $md[] = '';
    $md[] = '</details>';
    $md[] = '';
}

$md[] = '## 4. EdNet courses (adults)';
$md[] = '';
$md[] = '| Course | For | Hours | Status | Modules | Quiz Qs | Progress |';
$md[] = '|---|---|---|---|---|---|---|';
foreach ($ed as $c) {
    $n = count($c['mods']);
    $md[] = $row(['**' . $cell($c['title']) . '**', $c['audience'], $c['hours'], MARK[$c['status']], $n ?: '—', $c['quiz'] ?: '—', '`' . $bar($c['t']['complete'], max(1, $n)) . '` ' . $pct($c['t']['complete'], $n)]);
}
$md[] = '';
foreach (array_filter($ed, fn ($c) => $c['mods'] !== []) as $c) {
    $md[] = '<details><summary><b>' . htmlspecialchars($c['title'], ENT_NOQUOTES) . '</b> — ' . MARK[$c['status']] . ' · ' . count($c['mods']) . ' modules</summary>';
    $md[] = '';
    $md[] = '| # | Module | Time | Key points | Activity | Quiz | Status |';
    $md[] = '|---|---|---|---|---|---|---|';
    foreach ($c['mods'] as $m) {
        $md[] = $row($m);
    }
    $md[] = '';
    $md[] = '</details>';
    $md[] = '';
}

$md[] = '## 5. ExamPrep and MindGames';
$md[] = '';
$md[] = '| Exam | Format | StudyMate level | Status | Built in step |';
$md[] = '|---|---|---|---|---|';
foreach ($exams as $e) {
    $md[] = $row($e);
}
$md[] = '';
$md[] = '| Game | Status | Built in step |';
$md[] = '|---|---|---|';
foreach ($games as $g) {
    $md[] = $row($g);
}
$md[] = '';
$md[] = '## 6. Olympiad, resources and the skill graph';
$md[] = '';
$md[] = '| Area | Plan | Status | Built in step |';
$md[] = '|---|---|---|---|';
foreach ($other as $o) {
    $md[] = $row($o);
}
$md[] = '';
$md[] = '## 7. Updating this tracker';
$md[] = '';
$md[] = '1. Write or edit content in `content/` following [content-guide.md](./content-guide.md) (a topic becomes ✅ when its lesson and 5+ practice questions are in `subject.json`; a TechKids module when its lessons, challenge and quiz are in `course.json`).';
$md[] = '2. Run `composer content` (and `composer summary` for the counts), then `composer check` — content validation tests must pass.';
$md[] = '3. Commit the regenerated `docs/content-tracker.md` with the content. CI fails if it is out of date.';
$md[] = '';

$out = implode("\n", $md) . "\n";
$file = "$root/docs/content-tracker.md";
if ($check) {
    $same = is_file($file) && file_get_contents($file) === $out;
    echo $same ? "Content tracker is up to date.\n" : "docs/content-tracker.md is out of date: run php scripts/content-tracker.php\n";
    exit($same ? 0 : 1);
}
file_put_contents($file, $out);
printf("Wrote docs/content-tracker.md (%d subjects, %d courses, %d EdNet courses).\n", count($smSubjects), count($tk), count($ed));
