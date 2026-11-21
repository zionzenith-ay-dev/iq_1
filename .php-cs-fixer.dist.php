<?php
/**
 * IQSkool — code style (PSR-12 plus a few house rules). Step 0.2 · docs/build-guide.md
 *
 * Check:  composer cs          (php-cs-fixer fix --dry-run --diff)
 * Fix:    php-cs-fixer fix
 * CI:     job "static" reports differences (not yet blocking while existing files are brought in line).
 *
 * Templates and page bodies that mix PHP with HTML are left to their authors: the fixer can't reflow HTML safely.
 * House rules: the header comment directly after <?php, strict types everywhere, short arrays, single quotes, no unused imports, trailing commas in multiline
 * arrays, and no closing tag in pure-PHP files.
 */
declare(strict_types=1);

$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__ . '/includes', __DIR__ . '/scripts', __DIR__ . '/config', __DIR__ . '/tests', __DIR__ . '/public/handlers', __DIR__ . '/public/api', __DIR__ . '/public/webhooks'])
    ->name('*.php')
    ->notPath('dev/')
    ->ignoreDotFiles(true)
    ->ignoreVCS(true);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setCacheFile(__DIR__ . '/storage/cache/php-cs-fixer.cache')
    ->setRules([
        '@PSR12' => true,
        'blank_line_after_opening_tag' => false,   // house style: the file's header comment follows <?php directly
        'method_argument_space' => ['on_multiline' => 'ignore'],   // long SQL calls are wrapped by hand; reflowing them would move the "sql: fixed fragment" markers
        'declare_strict_types' => true,
        'array_syntax' => ['syntax' => 'short'],
        'single_quote' => true,
        'no_unused_imports' => true,
        'trailing_comma_in_multiline' => ['elements' => ['arrays']],
        'no_closing_tag' => true,
        'no_trailing_whitespace' => true,
        'no_whitespace_in_blank_line' => true,
        'concat_space' => ['spacing' => 'one'],
        'binary_operator_spaces' => ['default' => 'single_space'],
        'line_ending' => true,
    ])
    ->setFinder($finder);
