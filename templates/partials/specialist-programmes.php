<?php
/**
 * Open Ed-specialist programmes in the EdNet Specialists tab (#specialists, PL-070): one card per programme with who
 * it is for, the specialist, the session length, places left, the hourly rate and an "Add to cart" box (hours a month ×
 * months; partials/buy-box). Programmes come from approved top-tier mentors (mentoring_browse()). None yet: a waitlist
 * note. Vars: $items (rows from mentoring_browse() with places left). Copy: marketing.specialists.book, mentoring.audiences.
 */
declare(strict_types=1);
$b = 'marketing.specialists.book'; ?>
<div class="specialists" id="specialists">
  <h3 class="specialists__title"><?= icon('heart') ?> <?= e(t("$b.title")) ?></h3>
  <p class="muted specialists__lead"><?= e(t("$b.lead")) ?></p>
  <?php if ($items === []): ?>
    <p class="specialists__none"><?= e(t("$b.none")) ?> <a class="btn btn--secondary btn--sm" href="/contact?topic=waitlist"><?= e(t("$b.none_cta")) ?></a></p>
  <?php else: ?>
  <ul class="specialists__grid">
    <?php foreach ($items as $o): $left = max(0, (int) $o['max_mentees'] - (int) $o['mentees']); ?>
    <li class="specialist-card">
      <div class="specialist-card__info">
        <p class="specialist-card__aud"><?= e(t('mentoring.audiences.' . $o['audience'])) ?><?= $o['subject'] ? ' · ' . e($o['subject']) : '' ?></p>
        <h4 class="specialist-card__title"><?= e($o['title']) ?></h4>
        <p class="specialist-card__by"><span class="specialist-card__avatar" aria-hidden="true"><?= icon('user') ?></span><?= e(t("$b.by", ['name' => $o['tutor_name']])) ?><?php if ($o['tier']): ?> <span class="badge badge--<?= e($o['tier']) ?>"><?= e(ucfirst((string) $o['tier'])) ?></span><?php endif; ?></p>
        <p class="specialist-card__text"><?= e(mb_strimwidth((string) $o['description'], 0, 220, '…')) ?></p>
        <?php if (($oa = mentoring_offer_areas($o)) !== []): ?><p class="specialist-card__areas"><?php foreach ($oa as $ak): ?><span class="chip"><?= e(t('mentoring.areas.' . $ak . '.title')) ?></span> <?php endforeach; ?></p><?php endif; ?>
        <p class="specialist-card__meta"><span><?= icon('clock') ?> <?= e(t("$b.session", ['n' => $o['session_minutes']])) ?></span><span><?= icon('users') ?> <?= e(t_count("$b.seats", (int) $left)) ?></span></p>
      </div>
      <?php view('partials/buy-box', ['kind' => 'specialist', 'ref' => $o['id'], 'title' => $o['title'], 'rate' => (int) $o['hourly_rate_minor'], 'return' => '/ednet?tab=schools#specialists', 'compact' => true]); ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</div>
