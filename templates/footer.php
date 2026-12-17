<?php
/** IQSkool — public page footer: brand line and a one-line newsletter sign-up; Products (with the new features), Services, Company
 * (with the FAQ) and Contact us columns; legal links. The main-menu products (StudyMate, TechKids, MindGames, EdNet) are not repeated here.
 * Resource Hub, Service status and What's new are linked from the developer dashboard (/dev), not the footer (PL-067). */
declare(strict_types=1);
$phone = (string) config('app.support_phone');
$digits = preg_replace('/[^+0-9]/', '', str_replace('(0)', '', $phone));
$tel = str_starts_with($digits, '0') ? '+234' . substr($digits, 1) : $digits;   // 0803… and +234 (0)80… both dial as +234803…
?>
</main>
<?php view('cookie-notice'); ?>
<footer class="site-footer">
  <div class="container site-footer__top">
    <div class="site-footer__about">
      <a class="brand brand--footer" href="/"><span class="brand__mark" aria-hidden="true"><?= icon('brain') ?></span><span class="brand__name"><?= e(t('common.brand')) ?></span></a>
      <p><?= e(t('common.footer.note')) ?></p>
    </div>
    <form class="site-footer__subscribe" method="get" action="/newsletter">
      <h2 class="site-footer__heading site-footer__news-title"><?= icon('inbox') ?><?= e(t('common.footer.newsletter_title')) ?></h2>
      <label class="visually-hidden" for="footer-email"><?= e(t('common.footer.newsletter_email')) ?></label>
      <input id="footer-email" type="email" name="email" autocomplete="email" placeholder="<?= e(t('common.footer.newsletter_placeholder')) ?>" required>
      <button class="btn btn--light" type="submit"><?= e(t('common.footer.newsletter_cta')) ?></button>
    </form>
  </div>
  <div class="container site-footer__grid">
    <nav aria-label="<?= e(t('common.footer.products')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.products')) ?></h2>
      <ul>
        <li><a href="/curriculum"><?= e(t('common.footer.curriculum')) ?></a></li>
        <li><a href="/products#examprep"><?= e(t('common.modules.examprep.name')) ?></a></li>
        <li><a href="/products"><?= e(t('common.footer.all_products')) ?></a></li><li><a href="/roadmap"><?= e(t('common.footer.roadmap')) ?></a></li>
        <li><a href="/help"><?= e(t('common.footer.help_centre')) ?></a></li>
        <li><a href="/q-fit-academy"><?= e(t('common.footer.qfit')) ?> <span class="site-footer__new"><?= e(t('common.footer.new')) ?></span></a></li>
      </ul>
    </nav>
    <nav aria-label="<?= e(t('common.footer.services')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.services')) ?></h2>
      <ul>
        <li><a href="/get-a-tutor"><?= e(t('common.footer.etutor')) ?></a></li><li><a href="/ednet"><?= e(t('common.footer.ednet')) ?></a></li>
        <li><a href="/olympiad"><?= e(t('common.modules.olympiad.name')) ?></a></li><li><a href="/ednet?tab=schools"><?= e(t('common.footer.schools')) ?></a></li>
        <li><a href="/ednet?tab=parents"><?= e(t('common.footer.parents')) ?></a></li><li><a href="/developers"><?= e(t('common.footer.developers')) ?></a></li>
        <li><a href="/ednet#specialists"><?= e(t('common.footer.specialists')) ?></a></li>
      </ul>
    </nav>
    <nav aria-label="<?= e(t('common.footer.company')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.company')) ?></h2>
      <ul>
        <li><a href="/about"><?= e(t('common.footer.about')) ?></a></li><li><a href="/how-it-works"><?= e(t('common.footer.how')) ?></a></li>
        <li><a href="/pricing-v2"><?= e(t('common.nav.pricing')) ?></a></li><li><a href="/faq"><?= e(t('common.footer.faq')) ?></a></li>
        <li><a href="/careers"><?= e(t('common.footer.careers')) ?></a></li><li><a href="/learn/studybox?tab=forum"><?= e(t('common.footer.study_forum')) ?></a></li>
        <li><a href="/contact"><?= e(t('common.footer.contact')) ?></a></li>
      </ul>
    </nav>
    <div class="site-footer__contact-col">
      <h2 class="site-footer__heading"><?= e(t('common.footer.contact_title')) ?></h2>
      <ul class="site-footer__contact">
        <li><span class="site-footer__contact-icon"><?= icon('inbox') ?></span><a href="mailto:<?= e(config('app.support_email')) ?>"><?= e(config('app.support_email')) ?></a></li>
        <li><span class="site-footer__contact-icon"><?= icon('message') ?></span><a href="tel:<?= e($tel) ?>"><?= e($phone) ?></a></li>
        <li><span class="site-footer__contact-icon"><?= icon('map') ?></span><span><?= e(config('app.address')) ?></span></li>
      </ul>
      <a class="btn btn--light btn--sm site-footer__contact-cta" href="/contact"><?= e(t('common.footer.contact_cta')) ?></a>
    </div>
  </div>
  <div class="container site-footer__bottom">
    <p><?= e(t('common.footer.copyright', ['year' => gmdate('Y')])) ?> · <?= e(t('common.footer.powered')) ?></p>
    <?php view('partials/currency-picker', ['id' => 'currency-select-footer', 'compact' => true]); ?>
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
