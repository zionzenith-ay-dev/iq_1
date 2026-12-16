<?php
/**
 * "Book a specialist or eTutor" on the EdNet page (#specialists, PL-070, PL-074): its own section before "How it works",
 * three cards a row on wide screens. Each card is short: who it is for, the programme name, the specialist, one line
 * of text (mentoring_offer_summary()), at most two area chips, session length and places left, then "Add to cart"
 * (hours a month × months; partials/buy-box). Programmes are rows in en_mentor_offers: approved mentors add and edit them
 * at /tutor/mentoring and an admin sets the card summary, order and status at /admin/mentors. None yet: a waitlist note.
 * A line under the grid points to /get-a-tutor for weekly eTutor classes.
 * Special-needs programmes say they start with the compulsory special-kid onboarding (PL-075).
 * Vars: $items (rows from mentoring_browse() with places left). Copy: marketing.specialists.book, mentoring.audiences.
 */
declare(strict_types=1);
$b = 'marketing.specialists.book'; ?>
<section class="section specialists" id="specialists" aria-labelledby="h-specialists"><div class="container">
  <?php view('partials/section-head', ['id' => 'h-specialists', 'title' => t("$b.title"), 'intro' => t("$b.lead")]); ?>
  <?php if ($items === []): ?>
    <p class="specialists__none"><?= e(t("$b.none")) ?> <a class="btn btn--secondary btn--sm" href="/contact?topic=waitlist"><?= e(t("$b.none_cta")) ?></a></p>
  <?php else: ?>
  <ul class="specialists__grid">
    <?php foreach ($items as $o): $left = max(0, (int) $o['max_mentees'] - (int) $o['mentees']); ?>
    <li class="specialist-card">
      <div class="specialist-card__info">
        <p class="specialist-card__aud"><?= e(t('mentoring.audiences.' . $o['audience'])) ?></p>
        <h3 class="specialist-card__title"><?= e($o['title']) ?></h3>
        <p class="specialist-card__by"><span class="specialist-card__avatar" aria-hidden="true"><?= icon('user') ?></span><?= e(t("$b.by", ['name' => $o['tutor_name']])) ?><?php if ($o['tier']): ?> <span class="badge badge--<?= e($o['tier']) ?>"><?= e(ucfirst((string) $o['tier'])) ?></span><?php endif; ?></p>
        <p class="specialist-card__text"><?= e(mentoring_offer_summary($o)) ?></p>
        <?php if ($o['audience'] === 'special_needs'): ?><p class="specialist-card__first"><?= icon('clipboard') ?> <?= e(t('onboarding.first_note')) ?></p><?php endif; ?>
        <?php if (($oa = array_slice(mentoring_offer_areas($o), 0, 2)) !== []): ?><p class="specialist-card__areas"><?php foreach ($oa as $ak): ?><span class="chip"><?= e(t('mentoring.areas.' . $ak . '.title')) ?></span> <?php endforeach; ?></p><?php endif; ?>
        <p class="specialist-card__meta"><span><?= icon('clock') ?> <?= e(t("$b.session", ['n' => $o['session_minutes']])) ?></span><span><?= icon('users') ?> <?= e(t_count("$b.seats", (int) $left)) ?></span></p>
      </div>
      <?php view('partials/buy-box', ['kind' => 'specialist', 'ref' => $o['id'], 'title' => $o['title'], 'rate' => (int) $o['hourly_rate_minor'], 'return' => '/ednet#specialists', 'compact' => true]); ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <p class="specialists__etutor"><?= icon('video') ?> <?= e(t("$b.etutor")) ?> <a href="/get-a-tutor"><?= e(t("$b.etutor_cta")) ?></a></p>
</div></section>
