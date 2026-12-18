<?php
/** IQSkool — labs (/author/labs, ?new=1, ?id=…): configure an interactive lab engine for a level; reviewed, then shown to learners. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/labs', function (array $user): void {
    $lab = isset($_GET['id']) ? cnt_lab((string) $_GET['id']) : null;
    $levels = array_column(curriculum_levels(), 'name', 'code');
    $engines = (array) trans_raw('author.engines');
    if ($lab !== null || isset($_GET['new'])):
        [$errors, $old] = form_state('cnt-lab');
        $val = $old + ($lab ? ['title' => $lab['title'], 'slug' => $lab['slug'], 'engine' => $lab['engine'], 'level' => $lab['level_code'], 'summary' => $lab['summary'], 'instructions' => $lab['instructions']] : []);
        $engine = (string) ($val['engine'] ?? $_GET['engine'] ?? 'number_line');
        $engine = isset(CNT_LAB_ENGINES[$engine]) ? $engine : 'number_line';
        $config = (array) ($old['config'] ?? ($lab && $lab['engine'] === $engine ? $lab['config'] : CNT_LAB_ENGINES[$engine]));
        $keys = (array) trans_raw('author.config_keys'); ?>
  <section class="panel">
    <p><a href="/author/labs">← <?= e(t('author.back')) ?></a></p>
    <h2 class="panel__title"><?= e($lab ? $lab['title'] : t('author.new_lab')) ?></h2>
    <?php if (!$lab): ?><form class="inline-form" method="get" action="/author/labs"><input type="hidden" name="new" value="1">
      <?php view('partials/field', ['name' => 'engine', 'label' => t('author.engine'), 'type' => 'select', 'errors' => [], 'old' => ['engine' => $engine], 'options' => $engines]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('author.show')) ?></button></form><?php endif; ?>
    <form class="form" method="post" action="/handlers/content-save-draft"><?= csrf_field() ?><input type="hidden" name="kind" value="lab"><input type="hidden" name="engine" value="<?= e($engine) ?>">
      <?php if ($lab): ?><input type="hidden" name="id" value="<?= e($lab['id']) ?>"><?php endif; ?>
      <p><strong><?= e(t('author.engine')) ?>:</strong> <?= e($engines[$engine]) ?></p>
      <?php view('partials/field', ['name' => 'title', 'label' => t('author.title'), 'required' => true, 'errors' => $errors, 'old' => $val]); ?>
      <?php view('partials/field', ['name' => 'slug', 'label' => t('author.slug'), 'errors' => $errors, 'old' => $val]); ?>
      <?php view('partials/field', ['name' => 'level', 'label' => t('author.level'), 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => $levels]); ?>
      <?php view('partials/field', ['name' => 'summary', 'label' => t('author.summary'), 'errors' => $errors, 'old' => $val]); ?>
      <?php view('partials/field', ['name' => 'instructions', 'label' => t('author.instructions'), 'type' => 'textarea', 'errors' => $errors, 'old' => $val]); ?>
      <fieldset class="role-picker"><legend><?= e(t('author.settings')) ?></legend><div class="field-row">
        <?php foreach (CNT_LAB_ENGINES[$engine] as $k => $default): $cid = "cfg-$k"; ?>
          <div class="field"><label for="<?= e($cid) ?>"><?= e($keys[$k] ?? $k) ?></label><input id="<?= e($cid) ?>" name="config[<?= e($k) ?>]" value="<?= e((string) ($config[$k] ?? $default)) ?>"<?= is_int($default) ? ' type="number"' : '' ?>></div>
        <?php endforeach; ?></div></fieldset>
      <button class="btn btn--primary" type="submit"><?= e(t('author.save')) ?></button>
    </form>
  </section>
  <?php if ($lab): ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('author.preview')) ?></h2><?php view('partials/lab', ['lab' => $lab]); ?></section>
  <?php view('partials/content-review', ['kind' => 'lab', 'row' => $lab, 'user' => $user]); endif; ?>
    <?php return; endif;
    $rows = cnt_labs(); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('flask') ?> <?= e(t('author.labs_title')) ?></h2>
    <p class="muted"><?= e(t('author.labs_lead')) ?></p>
    <p class="form-actions"><a class="btn btn--primary btn--sm" href="/author/labs?new=1"><?= e(t('author.new_lab')) ?></a></p>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('author.no_labs')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $r): ?>
      <li class="row-card"><span><span class="chip"><?= e(t('author.statuses.' . $r['status'])) ?></span> <strong><?= e($r['title']) ?></strong>
        <br><small class="muted"><?= e($engines[$r['engine']] ?? $r['engine']) ?> · <?= e($levels[$r['level_code']] ?? $r['level_code']) ?></small></span>
        <a href="/author/labs?id=<?= e($r['id']) ?>"><?= e(t('author.open')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
