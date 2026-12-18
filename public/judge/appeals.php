<?php
/**
 * IQSkool — appeals (/judge/appeals): parents' appeals against published results, by paper code; the head judge
 * upholds (optionally with new points for the appealed problem; score and ranks recomputed) or rejects, with a note the
 * parent sees. Roles: judge · Step 3.1 · ol_appeals_for_judge(), ol_appeal_decide()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/judge/appeals', function (array $user): void {
    $appeals = ol_appeals_for_judge($user); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('olympiad.jd_appeals')) ?></h2><p class="muted"><?= e(t('olympiad.jd_appeals_lead')) ?></p>
    <?php if ($appeals === []): ?><p class="muted"><?= e(t('olympiad.jd_appeals_none')) ?></p><?php endif; ?></section>
  <?php foreach ($appeals as $a): ?>
  <section class="panel" aria-labelledby="ap-<?= e($a['id']) ?>"><h3 class="panel__title" id="ap-<?= e($a['id']) ?>"><?= e($a['contest']) ?> · <?= e($a['code']) ?> <span class="chip"><?= e(t('olympiad.ap_status_' . $a['status'])) ?></span></h3>
    <p><?= $a['position'] !== null ? e(t('olympiad.ap_about_problem', ['n' => $a['position']])) . ' ' : '' ?><a href="/judge/marking?contest=<?= e($a['contest_id']) ?>&amp;paper=<?= e($a['code']) ?>"><?= e(t('olympiad.jd_open')) ?></a></p>
    <blockquote><?= nl2br(e((string) $a['reason'])) ?></blockquote>
    <?php if ($a['status'] !== 'open'): ?><p class="muted"><?= e((string) $a['decision_note']) ?></p>
    <?php elseif ($a['role'] === 'head'): ?>
    <form class="form" method="post" action="/handlers/judge-mark"><?= csrf_field() ?><input type="hidden" name="action" value="appeal"><input type="hidden" name="appeal" value="<?= e($a['id']) ?>">
      <?php if ($a['position'] !== null): ?><div class="field"><label for="np-<?= e($a['id']) ?>"><?= e(t('olympiad.ap_new_points')) ?></label><input id="np-<?= e($a['id']) ?>" name="points" type="number" min="0" step="0.5"></div><?php endif; ?>
      <div class="field"><label for="dn-<?= e($a['id']) ?>"><?= e(t('olympiad.ap_note')) ?></label><textarea id="dn-<?= e($a['id']) ?>" name="note" rows="3" maxlength="1000" required></textarea></div>
      <p class="form-actions"><button class="btn btn--primary" type="submit" name="decision" value="uphold"><?= e(t('olympiad.ap_uphold')) ?></button><button class="btn btn--secondary" type="submit" name="decision" value="reject"><?= e(t('olympiad.ap_reject')) ?></button></p>
    </form>
    <?php else: ?><p class="muted"><?= e(t('olympiad.ap_head_only')) ?></p><?php endif; ?></section>
  <?php endforeach; ?>
<?php });
