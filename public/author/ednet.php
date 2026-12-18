<?php
/** IQSkool — EdNet course builder (/author/ednet, ?new=1, ?edit=slug): start and edit CPD course drafts; admins publish. Roles: author · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/ednet', function (array $user): void {
    $courses = author_ednet_courses();
    $st = (array) trans_raw('admin.en_statuses');
    $aud = (array) trans_raw('author.audiences');
    $edit = (string) ($_GET['edit'] ?? '');
    $c = $edit !== '' ? (array_values(array_filter($courses, fn ($x) => $x['slug'] === $edit && in_array($x['status'], ['draft', 'coming_soon'], true)))[0] ?? null) : null;
    if ($c !== null || isset($_GET['new'])):
        [$errors, $old] = form_state('author-ednet');
        $val = $old + ($c ? ['slug' => $c['slug'], 'title' => json_decode((string) $c['title'], true)['en'] ?? '', 'category' => $c['category'], 'audience' => $c['audience'],
                              'cpd_hours' => (float) $c['cpd_hours'], 'modules_count' => $c['modules_count']] : ['cpd_hours' => 2, 'modules_count' => 4]); ?>
  <section class="panel">
    <p><a href="/author/ednet">← <?= e(t('author.back')) ?></a></p>
    <h2 class="panel__title"><?= e($c ? (string) $val['title'] : t('author.new_course')) ?></h2>
    <form class="form" method="post" action="/handlers/author-catalog-save"><?= csrf_field() ?><input type="hidden" name="kind" value="ednet">
      <?php if ($c): ?><input type="hidden" name="existing" value="<?= e($c['slug']) ?>"><?php else: view('partials/field', ['name' => 'slug', 'label' => t('author.slug'), 'errors' => $errors, 'old' => $val]); endif; ?>
      <?php view('partials/field', ['name' => 'title', 'label' => t('author.title'), 'required' => true, 'errors' => $errors, 'old' => $val]); ?>
      <div class="field-row">
        <?php view('partials/field', ['name' => 'category', 'label' => t('author.category'), 'errors' => $errors, 'old' => $val]); ?>
        <?php view('partials/field', ['name' => 'audience', 'label' => t('author.audience'), 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => $aud]); ?>
        <?php view('partials/field', ['name' => 'cpd_hours', 'label' => t('author.hours'), 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
        <?php view('partials/field', ['name' => 'modules_count', 'label' => t('author.modules_count'), 'type' => 'number', 'errors' => $errors, 'old' => $val]); ?>
      </div>
      <button class="btn btn--primary" type="submit"><?= e(t('author.save')) ?></button>
    </form>
  </section>
    <?php return; endif; ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('award') ?> <?= e(t('author.ednet_title')) ?></h2>
    <p class="muted"><?= e(t('author.ednet_lead')) ?></p>
    <p class="form-actions"><a class="btn btn--primary btn--sm" href="/author/ednet?new=1"><?= e(t('author.new_course')) ?></a></p>
  </section>
  <section class="panel">
    <ul class="list-plain"><?php foreach ($courses as $r): $title = json_decode((string) $r['title'], true)['en'] ?? (string) $r['title']; ?>
      <li class="row-card"><span><span class="chip"><?= e($st[$r['status']] ?? $r['status']) ?></span> <strong><?= e($title) ?></strong>
        <br><small class="muted"><?= e($aud[$r['audience']] ?? $r['audience']) ?> · <?= e(t('author.hours')) ?>: <?= e((float) $r['cpd_hours']) ?> · <?= e(t('author.modules')) ?>: <?= e($r['modules_count']) ?></small></span>
        <?php if (in_array($r['status'], ['draft', 'coming_soon'], true)): ?><a href="/author/ednet?edit=<?= e($r['slug']) ?>"><?= e(t('author.edit')) ?><span class="visually-hidden"> — <?= e($title) ?></span></a><?php endif; ?></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
