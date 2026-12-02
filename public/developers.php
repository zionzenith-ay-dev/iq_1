<?php
/**
 * IQSkool — developer portal (/developers): how apps and school systems connect to IQSkool: app tokens and scopes,
 * the endpoints available today, errors and limits, signed webhooks (with a verification example) and OneRoster
 * exports. Generated from the code where possible (scopes, events). Roles: public · Step 3.5 · docs/API.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'developers', 'title' => t('marketing.developers.meta.title'), 'description' => t('marketing.developers.meta.description')], function (): void {
    $d = t_list('marketing.developers');
    $endpoints = [
        ['GET', '/api/v1/notifications', 'notifications:read', $d['ep_notifications']],
        ['GET', '/api/v1/olympiad/leaderboard?contest=<slug>', $d['public'], $d['ep_leaderboard']],
        ['GET', '/api/v1/school/seats?org=<id>', $d['session_school'], $d['ep_seats']],
        ['POST', '/api/v1/billing/school-quotes', $d['session_school'], $d['ep_quotes']],
        ['GET', '/api/v1/content-packs', $d['session_learner'], $d['ep_packs']],
        ['POST', '/api/v1/sync/batches', $d['session_learner'], $d['ep_sync']],
    ];
    $verify = <<<'CODE'
// PHP: check an IQSkool webhook before trusting it
$header = $_SERVER['HTTP_X_IQS_SIGNATURE'] ?? '';          // "t=1700000000,v1=<hex>"
parse_str(str_replace(',', '&', $header), $sig);
$body = file_get_contents('php://input');
$expected = hash_hmac('sha256', $sig['t'] . '.' . $body, getenv('IQS_WEBHOOK_SECRET'));
$fresh = abs(time() - (int) $sig['t']) < 300;
if (!$fresh || !hash_equals($expected, $sig['v1'] ?? '')) {
    http_response_code(401);
    exit;
}
CODE; ?>
<section class="section"><div class="container prose">
  <h1><?= e($d['title']) ?></h1>
  <p class="lead"><?= e($d['lead']) ?></p>
  <h2><?= e($d['tokens_title']) ?></h2>
  <p><?= e($d['tokens_text']) ?></p>
  <p><?= e($d['scopes']) ?> <?php foreach (API_TOKEN_SCOPES as $s): ?><code><?= e($s) ?></code> <?php endforeach; ?></p>
  <pre><code>curl -H "Authorization: Bearer iqs_…" https://iqskool.com/api/v1/notifications</code></pre>
  <h2><?= e($d['endpoints_title']) ?></h2>
  <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e($d['endpoints_title']) ?></caption>
    <thead><tr><th scope="col"><?= e($d['th_endpoint']) ?></th><th scope="col"><?= e($d['th_auth']) ?></th><th scope="col"><?= e($d['th_what']) ?></th></tr></thead>
    <tbody><?php foreach ($endpoints as [$m, $path, $auth, $what]): ?><tr><td><code><?= e($m . ' ' . $path) ?></code></td><td><?= e($auth) ?></td><td><?= e($what) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <h2><?= e($d['errors_title']) ?></h2>
  <p><?= e($d['errors_text']) ?></p>
  <pre><code>{"type": "https://iqskool.com/problems/rate_limited", "title": "rate_limited", "status": 429}</code></pre>
  <h2><?= e($d['webhooks_title']) ?></h2>
  <p><?= e($d['webhooks_text']) ?></p>
  <p><?= e($d['events']) ?> <?php foreach (WEBHOOK_EVENTS as $ev): ?><code><?= e($ev) ?></code> <?php endforeach; ?></p>
  <pre><code><?= e($verify) ?></code></pre>
  <h2><?= e($d['oneroster_title']) ?></h2>
  <p><?= e($d['oneroster_text']) ?></p>
  <h2><?= e($d['principles_title']) ?></h2>
  <?php view('partials/checklist', ['items' => $d['principles']]); ?>
  <p><?= e($d['contact']) ?> <a href="mailto:<?= e((string) config('app.support_email')) ?>"><?= e((string) config('app.support_email')) ?></a></p>
</div></section>
<?php });
