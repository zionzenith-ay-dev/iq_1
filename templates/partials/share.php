<?php
/**
 * IQSkool — Share button (PL-082): a small menu to share a page by WhatsApp, X, Facebook, LinkedIn or email, or copy
 * the link. Works without JavaScript (plain links); with JavaScript a "Share…" button opens the phone's share sheet
 * and Copy link copies to the clipboard (app.js / dashboard.js). Nothing is tracked.
 * Vars: $url (absolute URL to share), $title (text that goes with it), $label (optional button text)
 * Copy: lang/en/common.php (share)
 */
declare(strict_types=1);

$u = rawurlencode((string) $url);
$tx = rawurlencode((string) $title);
$links = [
    'whatsapp' => 'https://wa.me/?text=' . $tx . '%20' . $u,
    'x' => 'https://twitter.com/intent/tweet?url=' . $u . '&text=' . $tx,
    'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $u,
    'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $u,
    'email' => 'mailto:?subject=' . $tx . '&body=' . $u,
];
?>
<details class="share">
  <summary class="btn btn--secondary btn--sm"><?= icon('share') ?> <?= e($label ?? t('common.share.button')) ?></summary>
  <div class="share__menu">
    <button class="share__native" type="button" data-share data-share-url="<?= e($url) ?>" data-share-title="<?= e($title) ?>" hidden><?= icon('share') ?> <?= e(t('common.share.native')) ?></button>
    <ul class="share__list">
      <?php foreach ($links as $k => $href): ?><li><a href="<?= e($href) ?>"<?= $k === 'email' ? '' : ' target="_blank" rel="noopener noreferrer"' ?>><?= e(t('common.share.' . $k)) ?></a></li><?php endforeach; ?>
    </ul>
    <p class="share__copy"><span class="share__url" data-copy-source><?= e($url) ?></span><button class="btn btn--sm btn--primary" type="button" data-copy data-copied-label="<?= e(t('common.share.copied')) ?>"><?= icon('link') ?> <?= e(t('common.share.copy')) ?></button></p>
  </div>
</details>
