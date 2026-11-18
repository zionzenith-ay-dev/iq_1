<?php
/**
 * IQSkool — helpers shared by db-migrate.php and db-seed.php: split SQL files and detect placeholders.
 */
declare(strict_types=1);

/** True when a .sql file has no SQL statements yet (only comments / {{PLACEHOLDER}}). */
function sql_is_placeholder(string $sql): bool
{
    return trim(sql_strip_comments($sql)) === '';
}

function sql_strip_comments(string $sql): string
{
    return implode("\n", array_filter(explode("\n", $sql), fn ($l) => !str_starts_with(ltrim($l), '--')));
}

/** Split a SQL script into statements on ";" outside quotes. */
function sql_split(string $sql): array
{
    $sql = sql_strip_comments($sql);
    $statements = [];
    $buffer = '';
    $quote = null;
    $len = strlen($sql);
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        if ($quote !== null) {
            $buffer .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $buffer .= $sql[++$i];
            } elseif ($ch === $quote) {
                $quote = null;
            }
            continue;
        }
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $quote = $ch;
        }
        if ($ch === ';') {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
            }
            $buffer = '';
            continue;
        }
        $buffer .= $ch;
    }
    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }
    return $statements;
}
