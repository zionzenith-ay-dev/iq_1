<?php
/**
 * IQSkool — curriculum: StudyMate levels (Elementary, Middle School, High School, A-Level) and subjects.
 * Public read functions now (step 0.6), including the curricula list (cur_frameworks); skill graph and frameworks in step 1.1.
 * Spec: docs/ARCHITECTURE.md §8.1 · content/studymate/
 */
declare(strict_types=1);

function curriculum_levels(): array
{
    $levels = db_all('SELECT code, name, classes, ages, min_age, max_age, summary FROM cur_levels ORDER BY sort_order');
    $subjects = db_all('SELECT level_code, code, name FROM cur_subjects WHERE active = 1 ORDER BY sort_order, name');
    foreach ($levels as &$level) {
        $level['subjects'] = array_values(array_filter($subjects, fn ($s) => $s['level_code'] === $level['code']));
    }
    return $levels;
}

/** The curricula StudyMate topics map to (cur_frameworks), by name, for the StudyMate page. */
function curriculum_frameworks(): array
{
    return db_all('SELECT code, name FROM cur_frameworks ORDER BY name');
}

function curriculum_level(string $code): ?array
{
    foreach (curriculum_levels() as $level) {
        if ($level['code'] === $code) {
            return $level;
        }
    }
    return null;
}
