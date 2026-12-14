<?php
/** IQSkool — public page footer: newsletter, contact details, link columns, legal links. */
declare(strict_types=1);
$phone = (string) config('app.support_phone');
$tel = preg_replace('/[^+0-9]/', '', str_replace('(0)', '', $phone));   // +234 (0)80… dials as +23480…
?>
</main>
<?php view('cookie-notice'); ?>
<footer class="site-footer">
  <div class="container site-footer__top">
    <div class="site-footer__about">
      <a class="brand brand--footer" href="/"><span class="brand__mark" aria-hidden="true"><?= icon('brain') ?></span><span class="brand__name"><?= e(t('common.brand')) ?></span></a>
      <p><?= e(t('common.footer.note')) ?></p>
      <div class="site-footer__newsletter">
        <h2 class="site-footer__heading"><?= e(t('common.footer.newsletter_title')) ?></h2>
        <p><?= e(t('common.footer.newsletter_text')) ?></p>
        <form class="site-footer__subscribe" method="get" action="/newsletter">
          <label class="visually-hidden" for="footer-email"><?= e(t('common.footer.newsletter_email')) ?></label>
          <input id="footer-email" type="email" name="email" autocomplete="email" placeholder="<?= e(t('common.footer.newsletter_placeholder')) ?>" required>
          <button class="btn btn--light" type="submit"><?= e(t('common.footer.newsletter_cta')) ?></button>
        </form>
      </div>
    </div>
    <div>
      <h2 class="site-footer__heading"><?= e(t('common.footer.contact_title')) ?></h2>
      <ul class="site-footer__contact">
        <li><?= icon('inbox') ?><a href="mailto:<?= e(config('app.support_email')) ?>"><?= e(config('app.support_email')) ?></a></li>
        <li><?= icon('message') ?><a href="tel:<?= e($tel) ?>"><?= e($phone) ?></a></li>
        <li><?= icon('map') ?><span><?= e(config('app.address')) ?></span></li>
      </ul>
    </div>
  </div>
  <div class="container site-footer__grid">
    <nav aria-label="<?= e(t('common.footer.products')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.products')) ?></h2>
      <ul>
        <?php foreach (site_modules() as $code => $m): ?><li><a href="/products#<?= e($code) ?>"><?= e(t("common.modules.$code.name")) ?></a></li><?php endforeach; ?>
        <li><a href="/products"><?= e(t('common.footer.all_products')) ?></a></li>
        <li><a href="/roadmap"><?= e(t('common.footer.roadmap')) ?></a></li>
      </ul>
    </nav>
    <nav aria-label="<?= e(t('common.footer.services')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.services')) ?></h2>
      <ul>
        <li><a href="/contact?topic=tutoring"><?= e(t('common.footer.etutor')) ?></a></li><li><a href="/ednet"><?= e(t('common.footer.ednet')) ?></a></li>
        <li><a href="/olympiad"><?= e(t('common.modules.olympiad.name')) ?></a></li><li><a href="/schools"><?= e(t('common.footer.schools')) ?></a></li>
        <li><a href="/parents"><?= e(t('common.footer.parents')) ?></a></li><li><a href="/developers"><?= e(t('common.footer.developers')) ?></a></li>
      </ul>
    </nav>
    <nav aria-label="<?= e(t('common.footer.company')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.company')) ?></h2>
      <ul>
        <li><a href="/about"><?= e(t('common.footer.about')) ?></a></li><li><a href="/how-it-works"><?= e(t('common.footer.how')) ?></a></li>
        <li><a href="/pricing"><?= e(t('common.nav.pricing')) ?></a></li><li><a href="/careers"><?= e(t('common.footer.careers')) ?></a></li>
        <li><a href="/blog"><?= e(t('common.footer.blog')) ?></a></li><li><a href="/contact"><?= e(t('common.footer.contact')) ?></a></li>
      </ul>
    </nav>
    <nav aria-label="<?= e(t('common.footer.help')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.help')) ?></h2>
      <ul>
        <li><a href="/q-fit-academy"><?= e(t('common.footer.qfit')) ?></a></li><li><a href="/changelog"><?= e(t('common.footer.changelog')) ?></a></li>
        <li><a href="/help"><?= e(t('common.footer.help_centre')) ?></a></li><li><a href="/status"><?= e(t('common.footer.status')) ?></a></li>
      </ul>
    </nav>
  </div>
  <div class="container site-footer__bottom">
    <p><?= e(t('common.footer.copyright', ['year' => gmdate('Y')])) ?> · <?= e(t('common.footer.powered')) ?></p>
    <nav aria-label="<?= e(t('common.footer.legal')) ?>">
      <ul class="site-footer__legal">
        <li><a href="/legal/terms"><?= e(t('common.footer.terms')) ?></a></li><li><a href="/legal/privacy"><?= e(t('common.footer.privacy')) ?></a></li>
        <li><a href="/legal/children-privacy"><?= e(t('common.footer.children_privacy')) ?></a></li><li><a href="/legal/cookies"><?= e(t('common.footer.cookies')) ?></a></li>
        <li><a href="/legal/refunds"><?= e(t('common.footer.refunds')) ?></a></li><li><a href="/legal/acceptable-use"><?= e(t('common.footer.acceptable_use')) ?></a></li>
      </ul>
    </nav>
  </div>
</footer>
</body>
</html>
