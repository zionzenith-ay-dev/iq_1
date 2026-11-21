<?php
/** IQSkool — code lab (/learn/techkids/lab, ?id=…|?new=1): HTML and CSS projects, saved to the account, previewed without scripts, shared to the portfolio. Roles: learner · Step 1.3 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/techkids/lab', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $p = isset($_GET['id']) ? tk_lab_project($profile, (string) $_GET['id']) : null; ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('code') ?> <?= e(t('techkids.lab_title')) ?></h2>
    <p class="muted"><?= e(t('techkids.lab_lead')) ?></p>
  </section>
  <?php if ($p !== null || isset($_GET['new'])):
      [$errors, $old] = form_state('tk-lab');
      $val = $old + ($p ? ['title' => $p['title'], 'html' => $p['code']] : ['title' => '', 'html' => TK_LAB_STARTER]); ?>
  <section class="panel">
    <p class="eyebrow"><a href="/learn/techkids/lab"><?= e(t('techkids.lab_back')) ?></a></p>
    <form class="form" method="post" action="/handlers/tk-lab-save"><?= csrf_field() ?><input type="hidden" name="action" value="save"><?php if ($p): ?><input type="hidden" name="id" value="<?= e($p['id']) ?>"><?php endif; ?>
      <?php view('partials/field', ['name' => 'title', 'label' => t('techkids.lab_name'), 'errors' => $errors, 'old' => $val]); ?>
      <div class="field<?= isset($errors['html']) ? ' field--error' : '' ?>"><label for="lab-code"><?= e(t('techkids.lab_code')) ?></label>
        <textarea id="lab-code" name="html" class="code-input lab-editor" rows="16" spellcheck="false" aria-describedby="lab-code-hint"><?= e((string) $val['html']) ?></textarea>
        <p class="field__hint" id="lab-code-hint"><?= e(t('techkids.lab_code_hint')) ?></p>
        <?php if (isset($errors['html'])): ?><p class="field__error"><?= e($errors['html']) ?></p><?php endif; ?></div>
      <button class="btn btn--primary" type="submit"><?= e(t('techkids.lab_save')) ?></button>
    </form>
  </section>
  <?php if ($p): ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('techkids.lab_preview')) ?></h2>
    <iframe class="lab-preview" src="/learn/techkids/lab-preview?id=<?= e($p['id']) ?>" sandbox="" title="<?= e(t('techkids.lab_preview_frame', ['title' => $p['title']])) ?>"></iframe>
    <?php if ($p['shared_at'] === null): ?><form class="form-actions" method="post" action="/handlers/tk-lab-save"><?= csrf_field() ?><input type="hidden" name="action" value="share"><input type="hidden" name="id" value="<?= e($p['id']) ?>">
      <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('techkids.lab_share')) ?></button></form>
    <?php else: ?><p class="chip"><?= e(t('techkids.lab_in_portfolio')) ?></p><?php endif; ?>
  </section>
  <?php endif; ?>
  <?php else: $list = tk_lab_projects($profile); ?>
  <section class="panel">
    <p class="form-actions"><a class="btn btn--primary btn--sm" href="/learn/techkids/lab?new=1"><?= e(t('techkids.lab_new')) ?></a></p>
    <?php if ($list === []): ?><p class="muted"><?= e(t('techkids.lab_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($list as $r): ?>
      <li class="row-card"><span><strong><?= e($r['title']) ?></strong><br><small class="muted"><?= e(t('techkids.lab_updated', ['date' => format_date($r['updated_at'], 'j M H:i')])) ?><?= $r['shared_at'] ? ' · ' . e(t('techkids.lab_in_portfolio')) : '' ?></small></span>
        <a href="/learn/techkids/lab?id=<?= e($r['id']) ?>"><?= e(t('techkids.lab_open')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
  <?php endif; ?>
<?php });
