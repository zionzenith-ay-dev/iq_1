<?php
/**
 * IQSkool — Q-Maths Quest question generator (pure functions; step 2.2 single-player).
 * Five worlds (add, subtract, multiply, divide, mixed) × five levels. Numbers grow with the level and the learner's age band,
 * so a 6-year-old adds within 10 while a 15-year-old works with three-digit numbers. Ten questions a round, typed answers;
 * stars: 6+ right = 1, 8+ = 2, all 10 = 3. A level opens when the one before has a star.
 * Spec: content/mindgames/qmaths/README.md · includes/mindgames_functions.php (progress)
 */
declare(strict_types=1);

const QM_WORLDS = ['add' => 'Addition', 'sub' => 'Subtraction', 'mul' => 'Multiplication', 'div' => 'Division', 'mixed' => 'Mixed'];
const QM_LEVELS = 5;
const QM_ROUND = 10;
const QM_STARS = [3 => 10, 2 => 8, 1 => 6];   // stars => right answers needed
/** Largest number used per level, multiplied by the band factor. */
const QM_MAX = [1 => 10, 2 => 20, 3 => 50, 4 => 100, 5 => 200];
const QM_BAND_FACTOR = ['little' => 0.5, 'junior' => 1.0, 'teen' => 2.5, 'senior' => 5.0];
/** Highest times table per level (little: capped at 5). */
const QM_TABLES = [1 => 3, 2 => 5, 3 => 7, 4 => 10, 5 => 12];

function qm_level_code(string $world, int $level): string
{
    return "qmaths:$world:$level";
}

function qm_valid(string $world, int $level): bool
{
    return isset(QM_WORLDS[$world]) && $level >= 1 && $level <= QM_LEVELS;
}

function qm_stars(int $right): int
{
    foreach (QM_STARS as $stars => $need) {
        if ($right >= $need) {
            return $stars;
        }
    }
    return 0;
}

/**
 * One round of questions: list of ['q' => '7 + 5', 'a' => 12]. $rand(min, max) is injectable for tests.
 */
function qm_generate(string $world, int $level, ?string $band, ?callable $rand = null): array
{
    $rand ??= fn (int $min, int $max): int => random_int($min, $max);
    $max = max(5, (int) round(QM_MAX[$level] * (QM_BAND_FACTOR[$band ?? 'junior'] ?? 1.0)));
    $table = $band === 'little' ? min(5, QM_TABLES[$level]) : QM_TABLES[$level] + ($band === 'senior' || $band === 'teen' ? 3 : 0);
    $out = [];
    for ($i = 0; $i < QM_ROUND; $i++) {
        $w = $world === 'mixed' ? ['add', 'sub', 'mul', 'div'][$rand(0, $band === 'little' ? 1 : 3)] : $world;
        switch ($w) {
            case 'add':
                $a = $rand(1, $max);
                $b = $rand(1, $max);
                $out[] = ['q' => "$a + $b", 'a' => $a + $b];
                break;
            case 'sub':
                $a = $rand(2, $max);
                $b = $rand(1, $a);
                $out[] = ['q' => "$a − $b", 'a' => $a - $b];
                break;
            case 'mul':
                $a = $rand(2, $table);
                $b = $rand(2, $band === 'little' ? 5 : 12);
                $out[] = ['q' => "$a × $b", 'a' => $a * $b];
                break;
            default:   // division with no remainder
                $b = $rand(2, $table);
                $a = $b * $rand(1, $band === 'little' ? 5 : 12);
                $out[] = ['q' => "$a ÷ $b", 'a' => intdiv($a, $b)];
        }
    }
    return $out;
}
