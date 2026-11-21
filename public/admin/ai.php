<?php
/** IQSkool — AI models (/admin/ai): self-hosted gateway status, model catalogue, prompt versions, eval gate and AI feature switches. Roles: admin · Step 2.3 · docs/ai-integration.md */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/ai', function (array $user): void {
    $ai = admin_ai_overview();
    $statuses = (array) trans_raw('admin.ai_model_statuses');
    $g = $ai['gateway']; ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('sparkle') ?> <?= e(t('admin.ai_title')) ?></h2>
    <p class="muted"><?= e(t('admin.ai_lead')) ?></p>
    <p><strong><?= e(t('admin.ai_gateway')) ?>:</strong> <span class="chip"><?= e(!$g['configured'] ? t('admin.ai_not_configured') : ($g['reachable'] ? t('admin.ai_reachable') : t('admin.ai_unreachable'))) ?></span></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.ai_models')) ?></h2>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.ai_models')) ?>"><table class="table">
      <thead><tr><th><?= e(t('admin.ai_role')) ?></th><th><?= e(t('admin.ai_candidates')) ?></th><th><?= e(t('admin.ai_licence')) ?></th><th><?= e(t('admin.ai_status')) ?></th></tr></thead>
      <tbody><?php foreach ($ai['models'] as $m): ?><tr><td><?= e($m['label']) ?></td><td class="wrap"><?= e($m['candidates']) ?></td><td><?= e($m['licence']) ?></td><td><?= e($statuses[$m['status']] ?? $m['status']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.ai_prompts')) ?></h2>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.ai_prompts')) ?>"><table class="table">
      <thead><tr><th><?= e(t('admin.ai_template')) ?></th><th><?= e(t('admin.ai_version')) ?></th><th><?= e(t('admin.ai_feature')) ?></th><th><?= e(t('admin.ai_evals')) ?></th></tr></thead>
      <tbody><?php foreach ($ai['prompts'] as $id => $p): ?><tr><td><code><?= e($id) ?></code></td><td><?= e($p['version']) ?></td><td class="wrap"><?= e($p['feature']) ?></td><td class="wrap"><?= e($p['evals']) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.ai_gate')) ?></h2>
    <p class="muted"><?= e(t('admin.ai_gate_lead')) ?></p>
    <dl class="facts"><?php foreach ($ai['eval_gate'] as $k => $v): ?><div><dt><?= e(t('admin.ai_gate_items.' . $k)) ?></dt><dd><?= e(is_float($v) && $v < 1 ? ($v * 100) . '%' : (string) $v) ?></dd></div><?php endforeach; ?></dl>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('admin.ai_switches')) ?></h2>
    <ul class="list-plain"><?php foreach ($ai['switches'] as $s): ?>
      <li class="row-card"><span><strong><?= e($s['label']) ?></strong> <small class="muted"><code><?= e($s['code']) ?></code></small></span>
        <span class="chip"><?= e(!$s['exists'] ? t('admin.ai_switch_missing') : t($s['enabled'] ? 'admin.on' : 'admin.off')) ?></span></li>
    <?php endforeach; ?></ul>
    <p class="form-actions"><a class="btn btn--secondary btn--sm" href="/admin/features"><?= e(t('admin.ai_manage')) ?></a></p>
  </section>
<?php });
