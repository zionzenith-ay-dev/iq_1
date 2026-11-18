<?php
/**
 * IQSkool — ExamPrep. Public exam catalogue now (step 0.6); CBT sessions, mocks and reports in step 2.1.
 * Spec: docs/ARCHITECTURE.md §8.3 · content/examprep/
 */
declare(strict_types=1);

function examprep_exams(): array
{
    return db_all('SELECT e.code, e.name, e.full_name, e.level_code, e.candidates, e.format, e.is_cbt, l.name AS level_name
                     FROM ep_exams e JOIN cur_levels l ON l.code = e.level_code
                    WHERE e.active = 1 ORDER BY e.sort_order');
}

function examprep_exam(string $code): ?array
{
    foreach (examprep_exams() as $exam) {
        if ($exam['code'] === $code) {
            return $exam;
        }
    }
    return null;
}
