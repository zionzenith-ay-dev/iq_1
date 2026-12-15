<?php
/**
 * IQSkool — announcement bar at the top of public pages (ntf_announcements via announcements_live()).
 * One announcement shows on its own; several rotate (public/assets/js/announcements.js) with a pause button and a
 * "next" button, and stack when JavaScript is off. The bar takes the tone of the first one. Step 0.6 · PL-066
 * @var list<array{id: string, message: string, link_url: string, link_text: string, tone: string}> $items
 */
declare(strict_types=1);

if ($items === []) {
    return;
}
$tone = in_array($items[0]['tone'] ?? 'info', ANNOUNCEMENT_TONES, true) ? $items[0]['tone'] : 'info';
$many = count($items) > 1;
?>
<div class="announce-bar announce-bar--<?= e($tone) ?>" role="region" aria-label="<?= e(t('common.announcements.label')) ?>"<?= $many ? ' data-announce data-play-label="' . e(t('common.announcements.play')) . '"' : '' ?>>
  <div class="announce-bar__inner">
    <?php if ($many): ?><button class="announce-bar__btn" type="button" data-announce-pause aria-pressed="false" aria-label="<?= e(t('common.announcements.pause')) ?>"><?= icon('pause') ?></button><?php endif; ?>
    <ul class="announce-bar__list"<?= $many ? ' aria-live="off"' : '' ?>>
      <?php foreach ($items as $i => $a): ?>
      <li class="announce-bar__item<?= $i === 0 ? ' is-current' : '' ?>"><?= e($a['message']) ?><?php if (($a['link_url'] ?? '') !== '' && ($a['link_text'] ?? '') !== ''): ?><a class="announce-bar__link" href="<?= e($a['link_url']) ?>"><?= e($a['link_text']) ?></a><?php endif; ?><?php if ($many): ?> <span class="announce-bar__count visually-hidden"><?= e(t('common.announcements.count', ['n' => $i + 1, 'total' => count($items)])) ?></span><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($many): ?><button class="announce-bar__btn" type="button" data-announce-next aria-label="<?= e(t('common.announcements.next')) ?>"><?= icon('chevron', 'announce-bar__next-icon') ?></button><?php endif; ?>
  </div>
</div>
