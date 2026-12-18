<?php
/** IQSkool — tutor listing (/tutor/listing): exams, subjects, monthly rate, sessions and capacity; go live when eligible. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/listing', function (array $user): void {
    $e = market_refresh_tutor($user['id']);
    $t = market_tutor($user['id']);
    [$errors, $old] = form_state('listing');
    $old += ['headline' => $t['headline'] ?? '', 'bio' => $t['bio'] ?? '', 'subjects' => implode(', ', $t['subjects'] ?? []), 'rate' => $t ? (int) $t['monthly_rate_minor'] / 100 : '',
             'sessions_per_week' => $t['sessions_per_week'] ?? 2, 'max_students' => $t['max_students'] ?? 10];
    $exams = $old['exams'] ?? ($t['exams'] ?? []); ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('market.listing_title')) ?> <span class="chip"><?= e(t('market.statuses.' . ($t['status'] ?? 'draft'))) ?></span>
      <?php if ($e['tier']): ?><span class="chip chip--<?= e($e['tier']) ?>"><?= e(t('market.tier_short.' . $e['tier'])) ?></span><?php endif; ?></h2>
    <p class="muted"><?= e(t('market.listing_lead')) ?></p>
    <?php if (!$e['eligible']): ?><p class="alert alert--warning"><?= e(t('market.not_eligible_yet')) ?></p><?php endif; ?>
    <form class="form" method="post" action="/handlers/tutor-listing-save"><?= csrf_field() ?>
      <?php view('partials/field', ['name' => 'headline', 'label' => t('market.headline'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'bio', 'label' => t('market.bio'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <fieldset class="role-picker"><legend><?= e(t('market.exams')) ?></legend>
        <?php foreach (examprep_exams() as $x): ?><label class="check"><input type="checkbox" name="exams[]" value="<?= e($x['code']) ?>"<?= in_array($x['code'], $exams, true) ? ' checked' : '' ?>><span><?= e($x['name']) ?></span></label><?php endforeach; ?>
        <?php if (!empty($errors['exams'])): ?><p class="field__error"><?= e($errors['exams']) ?></p><?php endif; ?>
      </fieldset>
      <?php view('partials/field', ['name' => 'subjects', 'label' => t('market.subjects'), 'errors' => $errors, 'old' => $old]); ?>
      <div class="field-row">
        <?php view('partials/field', ['name' => 'rate', 'label' => t('market.rate'), 'type' => 'number', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'sessions_per_week', 'label' => t('market.sessions'), 'type' => 'number', 'errors' => $errors, 'old' => $old]); ?>
      </div>
      <?php view('partials/field', ['name' => 'max_students', 'label' => t('market.max_students'), 'type' => 'number', 'errors' => $errors, 'old' => $old]); ?>
      <div class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="save"><?= e(t('market.save')) ?></button>
        <button class="btn btn--primary" type="submit" name="action" value="activate"><?= e(t('market.activate')) ?></button>
        <?php if (($t['status'] ?? '') === 'active'): ?><button class="btn btn--ghost" type="submit" name="action" value="pause"><?= e(t('market.pause')) ?></button><?php endif; ?></div>
    </form>
  </section>
<?php });
