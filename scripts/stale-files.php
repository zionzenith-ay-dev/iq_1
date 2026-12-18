<?php
/**
 * IQSkool — finds code files that earlier releases deleted or moved (config/removed_files.php) but that are still on
 * this server, because the upload copied the new release over the old one without deleting anything (cPanel File
 * Manager, FTP). A stale page can shadow its new version or keep an old page reachable, so remove them after
 * every upload that is not a fresh release folder.
 *
 * Usage:   php scripts/stale-files.php [--delete]     (lists them; --delete removes them)
 * Exit:    0 none left · 1 stale files found (without --delete) or a file could not be removed
 * Step 0.4 · docs/deployment.md §3 · docs/hosting-guide.md §2
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$delete = in_array('--delete', $argv, true);
/** @var list<string> $removed */
$removed = require $root . '/config/removed_files.php';
$left = 0;
foreach ($removed as $rel) {
    $path = $root . '/' . $rel;
    if (!is_file($path)) {
        continue;
    }
    if ($delete && @unlink($path)) {
        echo "removed  $rel\n";
        continue;
    }
    echo ($delete ? 'FAILED   ' : 'stale    ') . "$rel\n";
    $left++;
}
if ($left === 0) {
    echo $delete ? "No stale files left.\n" : "No stale files.\n";
    exit(0);
}
echo $delete ? "$left file(s) could not be removed.\n" : "$left stale file(s). Run: php scripts/stale-files.php --delete\n";
exit(1);
