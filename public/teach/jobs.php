<?php
/**
 * IQSkool — jobs (/teach/jobs, ?job=<id> to read and apply): vacancies from verified schools; apply with a cover note
 * and choose which IQSkool certificates to share; follow or withdraw your applications. Schools post vacancies from
 * /school/teachers. Roles: teacher · Step 2.4 · connect_jobs(), connect_job_apply()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/jobs', function (array $user): void {
    $subject = trim((string) ($_GET['subject'] ?? ''));
    $jobs = connect_jobs($user['id'], $subject);
    $job = null;
    foreach (connect_jobs($user['id']) as $j) {
        if ($j['id'] === ($_GET['job'] ?? '')) {
            $job = $j;
        }
    }
    if ($job !== null) {
        [$errors, $old] = form_state('job-apply');
        $creds = [];
        foreach (connect_my_credentials($user['id']) as $c) {
            $creds[$c['id']] = $c['name'] . ' (' . $c['verification_code'] . ')';
        } ?>
  <section class="panel"><p class="eyebrow"><a href="/teach/jobs"><?= e(t('teach.jb_title')) ?></a></p>
    <h2 class="panel__title"><?= e($job['title']) ?></h2>
    <p class="muted"><?= e($job['school']) ?><?= $job['location'] ? ' · ' . e($job['location']) : '' ?><?= $job['closes_on'] ? ' · ' . e(t('teach.jb_closes', ['date' => format_date((string) $job['closes_on'])])) : '' ?></p>
    <div class="prose"><?php foreach (preg_split('/\R{2,}/', (string) $job['description']) ?: [] as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></div>
    <?php if ($job['my_status'] !== null): ?><p class="alert alert--info" role="status"><?= e(t('teach.jb_applied_status', ['status' => t('teach.jb_status_' . $job['my_status'])])) ?></p>
    <?php else: ?>
    <form class="form" method="post" action="/handlers/job-apply" novalidate><?= csrf_field() ?><input type="hidden" name="job" value="<?= e($job['id']) ?>">
      <?php view('partials/field', ['name' => 'note', 'label' => t('teach.jb_note'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'required' => true, 'hint' => t('teach.jb_note_hint')]); ?>
      <?php if ($creds !== []): ?><?php view('partials/form-field', ['name' => 'credentials', 'label' => t('teach.jb_share'), 'type' => 'checkboxes', 'options' => $creds, 'errors' => $errors, 'old' => $old]); ?>
      <?php else: ?><p class="muted"><small><?= e(t('teach.jb_no_creds')) ?></small></p><?php endif; ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.jb_apply')) ?></button></p>
    </form><?php endif; ?></section>
<?php
        return;
    }
    $apps = connect_my_applications($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.jb_title')) ?></h2><p class="muted"><?= e(t('teach.jb_lead')) ?></p>
    <form class="form form--inline" method="get" action="/teach/jobs"><div class="field"><label for="jb-subject"><?= e(t('teach.mt_subject')) ?></label><input id="jb-subject" name="subject" value="<?= e($subject) ?>"></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('teach.res_filter')) ?></button></div></form>
    <?php if ($jobs === []): ?><p class="muted"><?= e(t('teach.jb_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($jobs as $j): ?>
      <li class="row-card"><span><a href="/teach/jobs?job=<?= e($j['id']) ?>"><strong><?= e($j['title']) ?></strong></a><br><small class="muted"><?= e($j['school']) ?><?= $j['location'] ? ' · ' . e($j['location']) : '' ?> · <?= e(implode(', ', $j['subjects'])) ?></small></span>
        <?php if ($j['my_status']): ?><span class="chip"><?= e(t('teach.jb_status_' . $j['my_status'])) ?></span><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
  <section class="panel" aria-labelledby="jb-mine"><h2 class="panel__title" id="jb-mine"><?= e(t('teach.jb_mine')) ?></h2>
    <?php if ($apps === []): ?><p class="muted"><?= e(t('teach.jb_mine_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($apps as $a): ?>
      <li class="row-card"><span><strong><?= e($a['title']) ?></strong><br><small class="muted"><?= e($a['school']) ?> · <?= e(format_date(substr((string) $a['created_at'], 0, 10))) ?></small></span>
        <span class="chips"><span class="chip"><?= e(t('teach.jb_status_' . $a['status'])) ?></span>
        <?php if (in_array($a['status'], ['submitted', 'shortlisted'], true)): ?>
          <form method="post" action="/handlers/job-apply"><?= csrf_field() ?><input type="hidden" name="action" value="withdraw"><input type="hidden" name="id" value="<?= e($a['id']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit" data-confirm="<?= e(t('teach.jb_withdraw_confirm')) ?>"><?= e(t('teach.jb_withdraw')) ?><span class="visually-hidden"> — <?= e($a['title']) ?></span></button></form>
        <?php endif; ?></span></li>
    <?php endforeach; ?></ul></section>
<?php });
