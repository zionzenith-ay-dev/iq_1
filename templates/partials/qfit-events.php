<?php
/**
 * Q-fit events list: date tile, title, track and location, summary, and (for past events) links to the event's
 * Facebook photos and YouTube video. Vars: $events (qf_events()), $empty (message when there are none), $past? (bool)
 */
declare(strict_types=1);
$ev = 'marketing.qfit.events';
$locations = qfit_locations();
$newTab = ' target="_blank" rel="noopener noreferrer"';
?>
<?php if ($events === []): ?>
  <p class="qfit-events__empty"><?= icon('calendar') ?><?= e($empty) ?></p>
<?php else: ?>
  <ol class="qfit-events<?= !empty($past) ? ' qfit-events--past' : '' ?>">
    <?php foreach ($events as $x): $loc = $x['location'] === 'online' ? t("$ev.online") : ($locations[$x['location']]['name'] ?? $x['location']); ?>
      <li class="qfit-event qfit-event--<?= e($x['programme']) ?>">
        <time class="qfit-event__date" datetime="<?= e(format_date($x['starts_at'], 'Y-m-d\TH:i')) ?>"><span><?= e(format_date($x['starts_at'], 'M')) ?></span><strong><?= e(format_date($x['starts_at'], 'j')) ?></strong></time>
        <div class="qfit-event__body">
          <h3 class="qfit-event__title"><?= e($x['title']) ?></h3>
          <p class="qfit-event__meta"><span><?= icon('clock') ?><?= e(format_date($x['starts_at'], 'D j M Y, g:ia')) ?></span><span><?= icon('pin') ?><?= e($loc) ?></span><span class="qfit-event__tag"><?= e(t("$ev.programme." . $x['programme'])) ?></span></p>
          <?php if ($x['summary'] !== ''): ?><p class="qfit-event__summary"><?= e($x['summary']) ?></p><?php endif; ?>
          <?php if (!empty($past) && ($x['facebook_url'] !== '' || $x['youtube_id'] !== '')): ?>
            <p class="qfit-event__links">
              <?php if ($x['facebook_url'] !== ''): ?><a href="<?= e($x['facebook_url']) ?>"<?= $newTab ?>><?= icon('facebook') ?><?= e(t("$ev.photos")) ?></a><?php endif; ?>
              <?php if ($x['youtube_id'] !== ''): ?><a href="https://www.youtube.com/watch?v=<?= e($x['youtube_id']) ?>"<?= $newTab ?>><?= icon('play') ?><?= e(t("$ev.video")) ?></a><?php endif; ?>
            </p>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
<?php endif;
