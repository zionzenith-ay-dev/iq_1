<?php
/**
 * IQSkool — first-run helper (composer setup): create .env from .env.example and give it a random APP_KEY.
 * Never overwrites an existing .env value except the placeholder APP_KEY.
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!is_file("$root/.env")) {
    copy("$root/.env.example", "$root/.env");
    echo "Created .env from .env.example\n";
}
$env = (string) file_get_contents("$root/.env");
if (str_contains($env, 'APP_KEY=change-me-to-a-long-random-string')) {
    file_put_contents("$root/.env", str_replace('APP_KEY=change-me-to-a-long-random-string', 'APP_KEY=' . bin2hex(random_bytes(32)), $env));
    echo "Generated a random APP_KEY in .env\n";
}
echo "Check DB_HOST / DB_USER / DB_PASS in .env point at your MariaDB 11.8, then run: composer migrate && composer seed-demo\n";
