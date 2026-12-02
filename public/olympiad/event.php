<?php
/**
 * IQSkool — public Olympiad event (/olympiad/event?slug=): what the contest is, who it is for, when it runs, how it is
 * marked, sponsors, and once results are final the leaderboard (first names only). Sponsor links show only to
 * signed-in adults (SG-09). Roles: public · Step 3.1 · ol_public_contest()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$c = site_safe(fn () => ol_public_contest((string) ($_GET['slug'] ?? '')), null);
if ($c === null) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
public_page(['key' => 'olympiad-event', 'title' => $c['name'] . ' — IQSkool Olympiad', 'description' => t('olympiad.ev_meta', ['name' => $c['name']])], function () use ($c): void {
    $now = gmdate('Y-m-d H:i:s');
    $state = $c['ends_at'] <= $now ? ($c['final'] ? 'final' : 'marking') : ($c['starts_at'] <= $now ? 'open' : 'upcoming');
    $adult = rh_can_see_affiliate_links(); ?>
<section class="hero hero--module"><div class="container">
  <p class="eyebrow"><a href="/olympiad">Olympiad</a> · <?= e(t('olympiad.ev_kind_' . $c['kind'])) ?></p>
  <h1><?= e($c['name']) ?></h1>
  <p class="lead"><?= e(t('olympiad.ev_state_' . $state)) ?></p>
  <table class="table"><tbody>
    <tr><th scope="row"><?= e(t('olympiad.ev_for')) ?></th><td><?= e(t('bands.names.' . $c['division'])) ?></td></tr>
    <tr><th scope="row"><?= e(t('olympiad.ev_when')) ?></th><td><?= e(format_date($c['starts_at'], 'j M Y, H:i') . ' – ' . format_date($c['ends_at'], 'j M Y, H:i')) ?> (WAT)</td></tr>
    <tr><th scope="row"><?= e(t('olympiad.ev_format')) ?></th><td><?= e(t('olympiad.ev_format_value', ['n' => $c['problems'], 'minutes' => (int) ($c['rules_data']['minutes'] ?? 30)])) ?></td></tr>
    <tr><th scope="row"><?= e(t('olympiad.ev_fee')) ?></th><td><?= (int) $c['entry_fee_minor'] === 0 ? e(t('olympiad.ev_free')) : e(format_money((int) $c['entry_fee_minor'])) ?></td></tr>
    <tr><th scope="row"><?= e(t('olympiad.ev_entries')) ?></th><td><?= e((string) $c['registered']) ?></td></tr>
  </tbody></table>
  <?php if (in_array($state, ['upcoming', 'open'], true)): ?><p><a class="btn btn--primary" href="<?= e(current_user() ? '/learn/olympiad' : '/login') ?>"><?= e(t('olympiad.ev_take_part')) ?></a></p><?php endif; ?>
  <p class="muted"><small><?= e(t('olympiad.ev_fair')) ?></small></p>
</div></section>
<section class="section"><div class="container">
  <h2><?= e(t('olympiad.lb_title')) ?></h2>
  <?php if (!$c['final']): ?><p class="muted"><?= e(t('olympiad.lb_not_yet')) ?></p>
  <?php elseif ($c['leaderboard'] === []): ?><p class="muted"><?= e(t('olympiad.lb_empty')) ?></p>
  <?php else: view('partials/leaderboard', ['rows' => $c['leaderboard'], 'caption' => $c['name']]); endif; ?>
  <?php if ($c['sponsors'] !== []): ?><h2><?= e(t('olympiad.ev_sponsors')) ?></h2><ul class="list-plain"><?php foreach ($c['sponsors'] as $s): ?>
    <li><?php if ($adult && $s['website']): ?><a href="<?= e($s['website']) ?>" rel="sponsored noopener"><?= e($s['name']) ?></a><?php else: ?><?= e($s['name']) ?><?php endif; ?> <small class="muted"><?= e(t('olympiad.sp_tier_' . $s['tier'])) ?></small></li><?php endforeach; ?></ul><?php endif; ?>
</div></section>
<?php });
