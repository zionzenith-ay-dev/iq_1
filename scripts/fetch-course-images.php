<?php
/**
 * IQSkool — copies the TechKids skill-track photos (config/techkids_tracks.php, from images.unsplash.com) into
 * public/assets/img/courses/<track>.jpg, the home page photos (config/home_photos.php) into public/assets/img/home/<key>.jpg,
 * and the product, EdNet and Q-fit page photos (config/page_photos.php) into public/assets/img/pages/<key>.jpg. Once a copy exists the site serves it instead of the Unsplash URL, so visitors'
 * browsers never contact Unsplash. Run it on a machine with internet access, then commit the new .jpg files.
 *
 * Usage: php scripts/fetch-course-images.php [--force]     (--force downloads again even when a copy exists)
 * Exit code 0 = every photo is present. Photos: Unsplash License (credit is appreciated, not required).
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$force = in_array('--force', $argv, true);

/** GET a URL with ext-curl (honours HTTPS_PROXY and CURL_CA_BUNDLE), else PHP streams; false on failure. */
function fetch_image(string $url): string|false
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => ['Accept: image/jpeg']]);
        if (($ca = getenv('CURL_CA_BUNDLE')) !== false && is_file($ca)) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca);
        }
        $body = curl_exec($ch);
        $ok = is_string($body) && curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 200;
        return $ok ? $body : false;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 30, 'header' => "Accept: image/jpeg\r\n"]]);
    return @file_get_contents($url, false, $ctx);
}
$jobs = [];
foreach ((array) config('techkids_tracks') as $key => $track) {
    $jobs[] = [(string) $key, (string) $track['image'], IQS_ROOT . "/public/assets/img/courses/$key.jpg"];
}
foreach ((array) config('home_photos') as $key => $url) {
    $jobs[] = ["home/$key", (string) $url, IQS_ROOT . "/public/assets/img/home/$key.jpg"];
}
foreach ((array) config('page_photos') as $key => $url) {
    $jobs[] = ["pages/$key", (string) $url, IQS_ROOT . "/public/assets/img/pages/$key.jpg"];
}
$failed = 0;
foreach ($jobs as [$key, $url, $file]) {
    if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0775, true)) {
        fwrite(STDERR, 'Cannot create ' . dirname($file) . "\n");
        exit(1);
    }
    if (is_file($file) && !$force) {
        echo "  have  $key\n";
        continue;
    }
    if (!str_starts_with($url, 'https://images.unsplash.com/')) {
        echo "  SKIP  $key: not an images.unsplash.com URL\n";
        $failed++;
        continue;
    }
    $data = fetch_image($url . '&fm=jpg&q=80');
    $info = $data === false ? false : @getimagesizefromstring($data);
    if ($data === false || $info === false || $info[2] !== IMAGETYPE_JPEG || strlen($data) > 2_000_000) {
        echo "  FAIL  $key: could not download a JPEG from $url\n";
        $failed++;
        continue;
    }
    file_put_contents($file, $data);
    printf("  got   %s (%dx%d, %d KB)\n", $key, $info[0], $info[1], intdiv(strlen($data), 1024));
}
echo $failed === 0 ? "All photos are self-hosted.\n" : "$failed photo(s) missing — the site keeps loading those from Unsplash.\n";
exit($failed === 0 ? 0 : 1);
