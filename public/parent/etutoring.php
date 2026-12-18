<?php
/**
 * IQSkool — each child’s eTutoring (/parent/etutoring): for each child, the educators they joined through an eTutor
 * link, their direct eTutoring classes (pay for a waiting place, see this month's lessons delivered against those
 * promised, homework, join a live lesson, rate the month), the open classes of their educators, and IQSkool's class
 * catalogue by level band (cohort, private and special-needs classes at IQSkool prices). The last section (#specialists, PL-075)
 * is specialists: the compulsory special-kid onboarding first, then the specialist programmes (/parent/mentoring sends here).
 * Roles: parent · Step 2.4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/etutoring', function (array $user): void {
    $children = child_list_for_guardian($user['id']);
    view('partials/etutor-head', ['role' => 'parent', 'active' => 'classes', 'learnerIds' => array_column($children, 'id'), 'lead' => t('etutor.parent_lead')]); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('link') ?> <?= e(t('etutor.head_join')) ?></h2>
    <form class="form form--inline" method="get" action="/etutor/join"><div class="field"><label for="et-code"><?= e(t('etutor.enter_code')) ?></label><input id="et-code" name="code" autocomplete="off" maxlength="12" required></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('etutor.continue')) ?></button></div></form>
  </section>
  <?php $band = (string) ($_GET['band'] ?? ''); $kind = (string) ($_GET['kind'] ?? ''); $catalogue = $children !== [] ? etutor_catalogue($band, $kind) : []; ?>
  <section class="panel" id="find" aria-labelledby="find-h"><h2 class="panel__title" id="find-h"><?= icon('search') ?> <?= e(t('etutor.find_title')) ?></h2>
    <p class="muted"><?= e(t('etutor.find_lead')) ?></p>
    <form class="form form--inline" method="get" action="/parent/etutoring#find">
      <div class="field"><label for="fb"><?= e(t('etutor.band')) ?></label><select id="fb" name="band"><option value=""><?= e(t('etutor.any')) ?></option>
        <?php foreach (array_keys(ETUTOR_BANDS) as $b): ?><option value="<?= e($b) ?>"<?= $b === $band ? ' selected' : '' ?>><?= e(t('etutor.bands.' . $b)) ?> — <?= e(format_money(etutor_band_price($b, 'cohort')[0])) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="fk"><?= e(t('etutor.class_kind')) ?></label><select id="fk" name="kind"><option value=""><?= e(t('etutor.any')) ?></option>
        <?php foreach (ETUTOR_KINDS as $k): ?><option value="<?= e($k) ?>"<?= $k === $kind ? ' selected' : '' ?>><?= e(t('etutor.kinds_short.' . $k)) ?></option><?php endforeach; ?></select></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('etutor.show_classes')) ?></button></div></form>
    <p class="field__hint"><?= t_money('etutor.price_note', ['private_elem' => etutor_band_price('jr-elem', 'private')[0], 'private_high' => etutor_band_price('sr-high', 'private')[0], 'special' => etutor_band_price('jr-elem', 'special')[1]]) ?></p>
    <?php if ($children !== [] && $catalogue === []): ?><p class="muted"><?= e(t('etutor.find_none')) ?></p><?php endif; ?>
    <?php if ($catalogue !== []): ?><div class="grid grid--2"><?php foreach ($catalogue as $o): $cid = 'c-' . substr(md5($o['id']), 0, 8); ?>
      <article class="card"><h3 class="card__title"><?= e($o['title']) ?></h3>
        <p class="muted"><small><?= e($o['educator_name']) ?> · <?= e(t('etutor.bands.' . $o['price_band'])) ?> · <?= e(t('etutor.kinds_short.' . $o['class_kind'])) ?><br><?= t_money('etutor.class_line', ['price' => (int) $o['monthly_price_minor']], ['subject' => $o['subject'], 'n' => $o['lessons_per_month'], 'min' => $o['lesson_minutes']]) ?></small></p>
        <?php if ($o['description']): ?><p><?= e((string) $o['description']) ?></p><?php endif; ?>
        <form class="form" method="post" action="/handlers/etutor-subscribe"><?= csrf_field() ?><input type="hidden" name="action" value="subscribe"><input type="hidden" name="offer" value="<?= e($o['id']) ?>">
          <div class="grid grid--2"><div class="field"><label for="<?= e($cid) ?>-l"><?= e(t('etutor.for_child')) ?></label><select id="<?= e($cid) ?>-l" name="learner"><?php foreach ($children as $c): ?><option value="<?= e($c['id']) ?>"><?= e($c['display_name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="<?= e($cid) ?>-m"><?= e(t('etutor.term')) ?></label><select id="<?= e($cid) ?>-m" name="months"><?php foreach ((array) config('payments.etutor_months') as $m): ?><option value="<?= e((string) $m) ?>"><?= e(t_count('etutor.months_n', (int) $m)) ?></option><?php endforeach; ?></select></div></div>
          <div class="form-actions"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('etutor.take_place')) ?><span class="visually-hidden"> — <?= e($o['title']) ?></span></button></div></form></article>
    <?php endforeach; ?></div><?php endif; ?>
  </section>
  <?php if ($children === []): ?><section class="panel"><p class="muted"><?= e(t('etutor.no_children')) ?> <a href="/children/add"><?= e(t('etutor.add_child')) ?></a></p></section><?php endif; ?>
  <?php foreach ($children as $c): view('partials/etutor-learner', ['learnerId' => $c['id'], 'name' => $c['display_name'], 'canPay' => true, 'heading' => true]); endforeach; ?>
  <?php view('partials/parent-specialists', ['user' => $user]);   // PL-075: specialists and special-kid onboarding, the last section ?>
<?php });
