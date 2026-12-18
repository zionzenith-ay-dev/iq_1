<?php
/**
 * IQSkool — papers (/judge/papers?contest=): finished papers by code only (never names), written answers marked by you
 * and by anyone, integrity flags to review; the head judge publishes results once everything is marked and reviewed.
 * Roles: judge · Step 3.1 · ol_papers(), ol_publish()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/judge/papers', function (array $user): void {
    $contestId = (string) ($_GET['contest'] ?? '');
    $papers = ol_papers($user, $contestId);
    $c = $papers === null ? null : ol_contest($contestId);
    if ($c === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('olympiad.jd_err_paper')) . '</p><a class="btn btn--secondary" href="/judge">' . e(t('olympiad.jd_title')) . '</a></section>';
        return;
    }
    $role = ol_judge_role($user, $contestId);
    $written = ol_has_written($contestId); ?>
  <section class="panel"><p class="eyebrow"><a href="/judge"><?= e(t('olympiad.jd_title')) ?></a></p>
    <h2 class="panel__title"><?= e($c['name']) ?> <span class="chip"><?= e(t('olympiad.jd_status_' . $c['status'])) ?></span></h2>
    <p class="muted"><?= e(t($written ? 'olympiad.jd_papers_lead' : 'olympiad.jd_papers_auto')) ?></p>
    <?php if ($role === 'head' && $c['status'] !== 'published'): ?>
      <form method="post" action="/handlers/judge-mark"><?= csrf_field() ?><input type="hidden" name="action" value="publish"><input type="hidden" name="contest" value="<?= e($contestId) ?>">
        <button class="btn btn--primary" type="submit" data-confirm="<?= e(t('olympiad.jd_publish_confirm')) ?>"<?= $c['ends_at'] > gmdate('Y-m-d H:i:s') ? ' disabled' : '' ?>><?= e(t('olympiad.jd_publish')) ?></button>
        <?php if ($c['ends_at'] > gmdate('Y-m-d H:i:s')): ?><small class="muted"><?= e(t('olympiad.jd_publish_after', ['date' => format_date($c['ends_at'], 'j M Y, H:i')])) ?></small><?php endif; ?></form>
    <?php endif; ?></section>
  <section class="panel"><?php if ($papers === []): ?><p class="muted"><?= e(t('olympiad.jd_no_papers')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($papers as $p): ?>
      <li class="row-card"><span><strong><?= e($p['code']) ?></strong> <?= $p['status'] === 'disqualified' ? '<span class="chip chip--danger">' . e(t('olympiad.jd_disqualified')) . '</span>' : '' ?>
        <?= (int) $p['flags'] > 0 ? '<span class="chip chip--danger">' . e(t('olympiad.jd_flags_n', ['n' => $p['flags']])) . '</span>' : '' ?><br>
        <small class="muted"><?= e(t('olympiad.jd_paper_line', ['written' => $p['written'], 'marked' => $p['marked'], 'mine' => $p['marked_by_me']])) ?></small></span>
        <a class="btn btn--secondary btn--sm" href="/judge/marking?contest=<?= e($contestId) ?>&amp;paper=<?= e($p['code']) ?>"><?= e(t((int) $p['written'] > 0 ? 'olympiad.jd_mark' : 'olympiad.jd_open')) ?><span class="visually-hidden"> — <?= e($p['code']) ?></span></a></li>
    <?php endforeach; ?></ul></section>
<?php });
