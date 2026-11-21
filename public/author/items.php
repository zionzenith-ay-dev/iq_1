<?php
/** IQSkool — questions (/author/items, ?new=1, ?id=…): multiple-choice practice items with hint and explanation, reviewed, then added to a topic's practice. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/items', function (array $user): void {
    $subjects = cnt_subject_options();
    $item = isset($_GET['id']) ? cnt_item((string) $_GET['id']) : null;
    if ($item !== null || isset($_GET['new'])):
        [$errors, $old] = form_state('cnt-item');
        $b = $item['body'] ?? [];
        $val = $old + ['q' => $b['q'] ?? '', 'hint' => $b['hint'] ?? '', 'explain' => $b['explain'] ?? '', 'answer' => (string) ($b['answer'] ?? ''), 'skill_id' => $item['skill_id'] ?? ''];
        $opts = (array) ($old['options'] ?? $b['options'] ?? []);
        $pick = $item ? $item['level_code'] . '/' . $item['subject_code'] : (string) ($old['subject'] ?? $_GET['subject'] ?? array_key_first($subjects));
        $split = cnt_split_subject($pick);
        $skills = $split ? array_column(cnt_skills($split[0], $split[1]), 'title', 'id') : []; ?>
  <section class="panel">
    <p><a href="/author/items">← <?= e(t('author.back')) ?></a></p>
    <h2 class="panel__title"><?= e($item ? t('author.kind_item') : t('author.new_item')) ?></h2>
    <?php if ($item): ?><p class="muted"><?= e($item['level_code'] . ' · ' . $item['subject_code'] . ' · ' . $item['topic_code']) ?> · <?= e(t('author.version', ['n' => $item['current_version']])) ?> ·
      <?= e($item['published_version'] ? t('author.live_version', ['n' => $item['published_version']]) : t('author.not_live')) ?></p>
    <?php else: ?><form class="inline-form" method="get" action="/author/items"><input type="hidden" name="new" value="1">
      <?php view('partials/field', ['name' => 'subject', 'label' => t('author.subject'), 'type' => 'select', 'errors' => [], 'old' => ['subject' => $pick], 'options' => $subjects]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('author.show')) ?></button></form><?php endif; ?>
    <form class="form" method="post" action="/handlers/content-save-draft"><?= csrf_field() ?><input type="hidden" name="kind" value="item">
      <?php if ($item): ?><input type="hidden" name="id" value="<?= e($item['id']) ?>"><?php else: ?><input type="hidden" name="subject" value="<?= e($pick) ?>">
        <?php view('partials/field', ['name' => 'topic', 'label' => t('author.topic'), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'options' => $split ? cnt_topics($split[0], $split[1]) : []]); ?><?php endif; ?>
      <?php view('partials/field', ['name' => 'q', 'label' => t('author.question'), 'type' => 'textarea', 'required' => true, 'errors' => $errors, 'old' => $val]); ?>
      <fieldset class="role-picker"><legend><?= e(t('author.answer')) ?></legend>
        <?php for ($i = 0; $i < 4; $i++): $oid = "opt-$i"; ?>
          <div class="option-row"><label class="check"><input type="radio" name="answer" value="<?= $i ?>"<?= (string) $i === (string) $val['answer'] ? ' checked' : '' ?>><span class="visually-hidden"><?= e(t('author.option', ['n' => $i + 1])) ?></span></label>
            <label class="visually-hidden" for="<?= e($oid) ?>"><?= e(t('author.option', ['n' => $i + 1])) ?></label><input id="<?= e($oid) ?>" class="input-wide" name="options[]" value="<?= e((string) ($opts[$i] ?? '')) ?>" placeholder="<?= e(t('author.option', ['n' => $i + 1])) ?>"></div>
        <?php endfor; ?>
      </fieldset>
      <?php foreach (['options', 'answer'] as $k): if (isset($errors[$k])): ?><p class="field__error"><?= e($errors[$k]) ?></p><?php endif; endforeach; ?>
      <?php view('partials/field', ['name' => 'hint', 'label' => t('author.hint'), 'errors' => $errors, 'old' => $val]); ?>
      <?php view('partials/field', ['name' => 'explain', 'label' => t('author.explain'), 'type' => 'textarea', 'errors' => $errors, 'old' => $val]); ?>
      <?php view('partials/field', ['name' => 'skill_id', 'label' => t('author.skill'), 'type' => 'select', 'errors' => $errors, 'old' => $val, 'options' => ['' => t('author.no_skill')] + $skills]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('author.save')) ?></button>
    </form>
  </section>
  <?php if ($item) { view('partials/content-review', ['kind' => 'item', 'row' => $item, 'user' => $user]); } ?>
    <?php return; endif;
    $filters = ['status' => (string) ($_GET['status'] ?? ''), 'subject' => (string) ($_GET['subject'] ?? '')];
    $rows = cnt_items($filters); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('list') ?> <?= e(t('author.items_title')) ?></h2>
    <p class="muted"><?= e(t('author.items_lead')) ?></p>
    <form class="inline-form" method="get" action="/author/items">
      <?php view('partials/field', ['name' => 'subject', 'label' => t('author.subject'), 'type' => 'select', 'errors' => [], 'old' => $filters, 'options' => ['' => t('author.any')] + $subjects]); ?>
      <?php view('partials/field', ['name' => 'status', 'label' => t('author.status'), 'type' => 'select', 'errors' => [], 'old' => $filters, 'options' => ['' => t('author.any')] + (array) trans_raw('author.statuses')]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('author.filter')) ?></button></form>
    <p class="form-actions"><a class="btn btn--primary btn--sm" href="/author/items?new=1"><?= e(t('author.new_item')) ?></a></p>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('author.no_items')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $r): $q = (string) (json_decode((string) $r['body'], true)['q'] ?? ''); ?>
      <li class="row-card"><span><span class="chip"><?= e(t('author.statuses.' . $r['status'])) ?></span> <strong><?= e(mb_strimwidth($q, 0, 110, '…')) ?></strong>
        <br><small class="muted"><?= e($r['level_code'] . ' · ' . $r['subject_code'] . ' · ' . $r['topic_code']) ?> · <?= e((string) $r['author_name']) ?></small></span>
        <a href="/author/items?id=<?= e($r['id']) ?>"><?= e(t('author.open')) ?><span class="visually-hidden"> — <?= e(mb_strimwidth($q, 0, 60, '…')) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
