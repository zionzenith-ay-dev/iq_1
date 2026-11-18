<?php
/** IQSkool — course page (/courses/course?slug=…): outcomes, lessons with progress, enrol or continue, certificate. Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/courses/course', function (array $user): void {
    $c = cpd_course((string) ($_GET['slug'] ?? ''));
    if ($c === null) {
        echo '<section class="panel"><p>' . e(t('cpd.not_found')) . '</p><a class="btn btn--secondary" href="/courses">' . e(t('cpd.title')) . '</a></section>';
        return;
    }
    $e = cpd_enrollment($user['id'], $c['id']);
    $until = course_access_until($user['id'], $c['slug']);
    $done = $e['completed_modules'] ?? [];
    $next = 0;
    foreach (array_keys($c['modules']) as $i) { if (!isset($done[(string) $i])) { $next = $i; break; } }
    $cert = null;
    if ($e && $e['status'] === 'completed') {
        foreach (cred_for_user($user['id']) as $cr) { if ($cr['course_slug'] === $c['slug']) { $cert = $cr['verification_code']; } }
    } ?>
  <section class="panel panel--hero">
    <div><p class="eyebrow"><?= e(t('cpd.audiences.' . $c['audience'])) ?> · <?= e(t('cpd.hours', ['n' => $c['hours']])) ?></p>
      <h2 class="panel__title"><?= e($c['title']) ?></h2><p class="muted"><?= e($c['summary']) ?></p></div>
    <div>
      <?php if ($c['status'] !== 'published'): ?><span class="chip"><?= e(t('cpd.coming_soon')) ?></span>
      <?php elseif ($cert): ?><a class="btn btn--primary" href="/certificate?code=<?= e($cert) ?>"><?= icon('medal') ?> <?= e(t('cpd.view_certificate')) ?></a>
      <?php elseif ($e && $until): ?><a class="btn btn--primary" href="/courses/lesson?slug=<?= e($c['slug']) ?>&amp;m=<?= e($next) ?>"><?= e(t('cpd.continue')) ?></a>
        <p class="muted"><?= e(t('cpd.progress', ['n' => (int) $e['progress_pct']])) ?> · <?= e(t('billing.access_until', ['date' => format_date($until)])) ?></p>
      <?php elseif ($until): ?>
        <form method="post" action="/handlers/cpd-enrol"><?= csrf_field() ?><input type="hidden" name="slug" value="<?= e($c['slug']) ?>">
          <button class="btn btn--primary" type="submit"><?= e(t('cpd.start')) ?></button></form>
      <?php else: ?>
        <?php if ($e): ?><p class="alert alert--warning"><?= e(t('billing.access_expired')) ?></p><?php endif; ?>
        <p class="muted"><?= e(t('billing.book_lead')) ?></p>
        <div class="form-actions"><?php foreach (billing_terms() as $m): $pr = billing_price('course.' . $c['slug'], $m); if (!$pr) { continue; } ?>
          <a class="btn btn--<?= $m === 3 ? 'primary' : 'secondary' ?>" href="/checkout?type=course&amp;slug=<?= e($c['slug']) ?>&amp;months=<?= e($m) ?>"><?= e(t('billing.term_short.' . $m)) ?> · <?= e(format_money((int) $pr['amount_minor'])) ?></a>
        <?php endforeach; ?></div>
      <?php endif; ?>
    </div>
  </section>
  <?php if ($c['outcomes']): ?>
    <section class="panel"><h2 class="panel__title"><?= e(t('cpd.outcomes')) ?></h2>
      <ul class="feature-list"><?php foreach ($c['outcomes'] as $o): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($o) ?></span></li><?php endforeach; ?></ul></section>
  <?php endif; ?>
  <?php if ($c['modules']): ?>
    <section class="panel"><h2 class="panel__title"><?= e(t('cpd.lessons')) ?></h2><p class="muted"><?= e(t('cpd.locked_hint')) ?></p>
      <ol class="list-plain lesson-list">
        <?php foreach ($c['modules'] as $i => $m): $isDone = isset($done[(string) $i]); ?>
          <li class="row-card"><span><strong><?= e(t('cpd.lesson', ['n' => $i + 1])) ?>: <?= e($m['title']) ?></strong><br><small class="muted"><?= e($m['summary']) ?></small></span>
            <span><?= $isDone ? '<span class="chip chip--win">' . e(t('cpd.done')) . '</span> ' : '' ?><small class="muted"><?= e(t('cpd.minutes', ['n' => $m['minutes']])) ?></small>
              <?php if ($e && $until): ?> <a class="btn btn--secondary btn--sm" href="/courses/lesson?slug=<?= e($c['slug']) ?>&amp;m=<?= e($i) ?>"><?= e(t('cpd.continue')) ?></a><?php endif; ?></span></li>
        <?php endforeach; ?>
      </ol></section>
  <?php endif; ?>
<?php });
