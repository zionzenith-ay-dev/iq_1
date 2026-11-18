<?php
/**
 * IQSkool — TechKids courses. Public catalogue reads now (step 0.6); labs, projects and portfolio in step 1.3.
 * Courses are included in the matching plan tier (Pro ₦4,500, Elite ₦6,500, Genius ₦9,000).
 * Spec: docs/ARCHITECTURE.md §8.2 · content/techkids/
 */
declare(strict_types=1);

const TECHKIDS_TIERS = ['free', 'pro', 'elite', 'genius'];

/** Published courses, optionally filtered by tier, age and category. */
function techkids_courses(?string $tier = null, ?int $age = null, ?string $category = null): array
{
    $sql = "SELECT slug, title, summary, category, tier, min_age, max_age, duration_weeks, runtime FROM tk_courses WHERE status = 'published'";
    $params = [];
    if ($tier !== null && in_array($tier, TECHKIDS_TIERS, true)) {
        $sql .= ' AND tier = ?';
        $params[] = $tier;
    }
    if ($age !== null) {
        $sql .= ' AND min_age <= ? AND max_age >= ?';
        array_push($params, $age, $age);
    }
    if ($category !== null && $category !== '') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }
    return db_all($sql . ' ORDER BY sort_order, title', $params);
}

function techkids_course(string $slug): ?array
{
    return db_one("SELECT slug, title, summary, category, tier, min_age, max_age, duration_weeks, runtime FROM tk_courses WHERE slug = ? AND status = 'published'", [$slug]);
}

/** Outline sections from content/techkids/<slug>/README.md (outcomes, modules, projects). */
function techkids_outline(string $slug): array
{
    $file = IQS_ROOT . '/content/techkids/' . basename($slug) . '/README.md';
    if (!is_file($file)) {
        return [];
    }
    $sections = [];
    $current = null;
    foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (str_starts_with($line, '## ')) {
            $current = trim(substr($line, 3));
            $sections[$current] = [];
        } elseif ($current !== null && preg_match('/^(?:- |\d+\. )(.+)$/', $line, $m)) {
            $sections[$current][] = $m[1];
        }
    }
    return $sections;
}
