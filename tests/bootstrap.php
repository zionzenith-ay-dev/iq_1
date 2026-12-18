<?php
/**
 * IQSkool — PHPUnit bootstrap: Composer autoload (test classes) + the app bootstrap (CLI mode: no headers or sessions).
 * Unit tests need no database; tests that do call db_available() and skip when it's down.
 * Run: composer test   (or vendor/bin/phpunit)
 */
declare(strict_types=1);

if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
}
require __DIR__ . '/../includes/bootstrap.php';
