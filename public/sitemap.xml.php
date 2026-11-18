<?php /** IQSkool — sitemap.xml (served at /sitemap.xml by Nginx and the dev router). Public URLs only. Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (site_public_urls() as $path) {
    if (in_array($path, ['/search', '/status'], true)) {
        continue;
    }
    echo '  <url><loc>' . e(url($path)) . "</loc></url>\n";
}
echo "</urlset>\n";
