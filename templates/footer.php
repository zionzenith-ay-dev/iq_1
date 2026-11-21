<?php
/** IQSkool — public page footer. */
declare(strict_types=1);
?>
</main>
<?php view('cookie-notice'); ?>
<footer class="site-footer">
  <div class="container site-footer__grid">
    <div>
      <a class="brand brand--footer" href="/"><span class="brand__mark" aria-hidden="true">IQ</span><span class="brand__name"><?= e(t('common.brand')) ?></span></a>
      <p class="muted"><?= e(t('common.footer.note')) ?></p>
      <p><a href="/newsletter"><?= e(t('marketing.newsletter.footer_title')) ?></a> <span class="muted">· <?= e(t('marketing.newsletter.footer_text')) ?></span></p>
    </div>
    <nav aria-label="<?= e(t('common.footer.products')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.products')) ?></h2>
      <ul><?php foreach (site_modules() as $code => $m): ?><li><a href="<?= e($m['url']) ?>"><?= e(t("common.modules.$code.name")) ?></a></li><?php endforeach; ?></ul>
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
        <li><a href="/help"><?= e(t('common.footer.help_centre')) ?></a></li><li><a href="/status"><?= e(t('common.footer.status')) ?></a></li>
        <li><a href="/changelog"><?= e(t('common.footer.changelog')) ?></a></li>
      </ul>
    </nav>
    <nav aria-label="<?= e(t('common.footer.legal')) ?>">
      <h2 class="site-footer__heading"><?= e(t('common.footer.legal')) ?></h2>
      <ul>
        <li><a href="/legal/terms"><?= e(t('common.footer.terms')) ?></a></li><li><a href="/legal/privacy"><?= e(t('common.footer.privacy')) ?></a></li>
        <li><a href="/legal/children-privacy"><?= e(t('common.footer.children_privacy')) ?></a></li><li><a href="/legal/cookies"><?= e(t('common.footer.cookies')) ?></a></li>
        <li><a href="/legal/refunds"><?= e(t('common.footer.refunds')) ?></a></li><li><a href="/legal/acceptable-use"><?= e(t('common.footer.acceptable_use')) ?></a></li>
      </ul>
    </nav>
  </div>
  <div class="container site-footer__bottom"><p class="muted"><?= e(t('common.footer.copyright', ['year' => gmdate('Y')])) ?></p></div>
</footer>
</body>
</html>
