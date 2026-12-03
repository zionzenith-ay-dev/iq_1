<?php
/**
 * IQSkool — quick load test with no extra tools (curl_multi): many simultaneous visitors on the public pages, sign-in
 * page and health check, then a report of throughput, latency percentiles and errors. For a baseline on a laptop or a
 * staging box; the full scenarios (signed-in journeys, checkout, CBT autosave) are k6 scripts in infra/load-tests/k6/.
 * Never run against production.
 *
 * Usage:   php scripts/load-test.php <base-url> [--concurrency=20] [--seconds=30] [--p95=800]
 * Exit:    0 within targets (no errors, p95 under --p95 ms) · 1 otherwise
 * Spec:    infra/load-tests/README.md · docs/cost-and-capacity.md §3 · docs/security-qa-checklist.md SQ-O07, SQ-U05
 */
declare(strict_types=1);

$base = rtrim((string) ($argv[1] ?? ''), '/');
if (!preg_match('#^https?://#', $base)) {
    fwrite(STDERR, "Usage: php scripts/load-test.php <base-url> [--concurrency=20] [--seconds=30] [--p95=800]\n");
    exit(1);
}
$opt = ['concurrency' => 20, 'seconds' => 30, 'p95' => 800];
foreach ($argv as $a) {
    if (preg_match('/^--(concurrency|seconds|p95)=(\d+)$/', $a, $m)) {
        $opt[$m[1]] = max(1, (int) $m[2]);
    }
}
if (preg_match('#^https?://(www\.)?iqskool\.com#', $base)) {
    fwrite(STDERR, "Refusing to load-test production.\n");
    exit(1);
}
// Weighted mix: what visitors mostly open.
$paths = ['/' => 5, '/pricing' => 2, '/studymate' => 2, '/techkids' => 1, '/examprep' => 1, '/login' => 3, '/register' => 1, '/help' => 1, '/healthz' => 2];
$pool = [];
foreach ($paths as $p => $w) {
    array_push($pool, ...array_fill(0, $w, $p));
}

$mh = curl_multi_init();
$start = microtime(true);
$end = $start + $opt['seconds'];
$times = [];
$byPath = [];
$errors = [];
$active = 0;
$add = function () use ($mh, $pool, $base, &$active): void {
    $active++;
    $path = $pool[array_rand($pool)];
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => ['User-Agent: IQSkool-load-test'], CURLOPT_PRIVATE => $path]);
    curl_multi_add_handle($mh, $ch);
};
for ($i = 0; $i < $opt['concurrency']; $i++) {
    $add();
}
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh, 0.5);
    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle'];
        $path = (string) curl_getinfo($ch, CURLINFO_PRIVATE);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $ms = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
        if ($info['result'] !== CURLE_OK || $code >= 500 || $code === 0 || $code === 429) {
            $errors[] = "$path → " . ($code ?: curl_error($ch));
        } else {
            $times[] = $ms;
            $byPath[$path][] = $ms;
        }
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        $active--;
        if (microtime(true) < $end) {
            $add();
        }
    }
} while ($active > 0);
curl_multi_close($mh);

$elapsed = microtime(true) - $start;
$pct = function (array $v, float $p): float {
    if ($v === []) {
        return 0.0;
    }
    sort($v);
    return $v[(int) min(count($v) - 1, floor($p / 100 * count($v)))];
};
$total = count($times) + count($errors);
printf("IQSkool load test · %s · %d visitors at once · %.0f s\n\n", $base, $opt['concurrency'], $elapsed);
printf("Requests %d · %.1f per second · errors %d (%.2f%%)\n", $total, $total / $elapsed, count($errors), $total ? count($errors) / $total * 100 : 0);
printf("Latency ms: p50 %.0f · p95 %.0f · p99 %.0f · max %.0f\n\n", $pct($times, 50), $pct($times, 95), $pct($times, 99), $times ? max($times) : 0);
ksort($byPath);
foreach ($byPath as $p => $v) {
    printf("  %-12s %5d requests · p50 %5.0f ms · p95 %5.0f ms\n", $p, count($v), $pct($v, 50), $pct($v, 95));
}
foreach (array_slice(array_count_values($errors), 0, 10) as $e => $n) {
    echo "  error ×$n  $e\n";
}
$ok = $errors === [] && $pct($times, 95) <= $opt['p95'];
echo "\n" . ($ok ? 'Within targets' : 'Outside targets') . " (no errors, p95 ≤ {$opt['p95']} ms).\n";
exit($ok ? 0 : 1);
