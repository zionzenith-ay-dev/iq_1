<?php
/** A card pointing to the matching topic on the FAQ page (/faq#<topic>). Every question now lives on /faq. Vars: $topic (a marketing.faq.topics key) */
declare(strict_types=1);
$topic = (string) ($topic ?? 'home');
?>
<aside class="faq-link" aria-label="<?= e(t('marketing.faq.link_title')) ?>">
  <span class="faq-link__icon" aria-hidden="true"><?= icon('help') ?></span>
  <div class="faq-link__body"><h2 class="faq-link__title"><?= e(t('marketing.faq.link_title')) ?></h2><p><?= e(t('marketing.faq.link_text', ['topic' => t("marketing.faq.topics.$topic")])) ?></p></div>
  <a class="btn btn--primary" href="/faq#<?= e($topic) ?>"><?= e(t('marketing.faq.link_cta')) ?> <span aria-hidden="true">→</span></a>
</aside>
