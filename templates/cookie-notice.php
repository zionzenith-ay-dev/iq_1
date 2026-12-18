<?php
/**
 * Cookie notice (public layout). IQSkool sets only essential cookies (session, CSRF, trusted child device), so there
 * is nothing to accept or refuse — this tells visitors so and links the cookie notice. Shown until dismissed; the
 * dismiss button (forms.js) stores the choice in an essential, first-party cookie for a year. Without JavaScript the
 * notice stays as a short line above the footer. Copy: lang/en/common.php (cookies). Step 0.5 · docs/privacy-engineering.md
 */
declare(strict_types=1);
if (isset($_COOKIE['iqs_cookie_notice'])) {
    return;
}
?>
<aside class="cookie-notice" aria-label="<?= e(t('common.cookies.label')) ?>" data-cookie-notice>
  <div class="container cookie-notice__inner">
    <p><?= e(t('common.cookies.text')) ?> <a href="/legal/cookies"><?= e(t('common.cookies.link')) ?></a></p>
    <button class="btn btn--secondary btn--sm" type="button" data-cookie-dismiss hidden><?= e(t('common.cookies.ok')) ?></button>
  </div>
</aside>
