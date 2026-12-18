<?php
/**
 * IQSkool — FAQ (/faq): every question and answer on one page, grouped by topic (getting started, plans and payments, each
 * product, parents, schools, teachers and Q-fit Academy), with topic links at the top. Product pages link here instead of
 * showing their own questions. Linked from the footer (Company).
 * Roles: public · Copy: lang/en/marketing.php (faq, and each section's faq list)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'faq', 'title' => t('marketing.faq.meta.title'), 'description' => t('marketing.faq.meta.description')], function (): void {
    $groups = [];
    $seen = [];   // a question shared by two topics is shown once, under the first
    foreach ((array) trans_raw('marketing.faq.topics') as $key => $label) {
        $items = array_values(array_filter(t_list("marketing.$key.faq"), function (array $item) use (&$seen): bool {
            $q = mb_strtolower(trim((string) $item['q']));
            if (isset($seen[$q])) {
                return false;
            }
            $seen[$q] = true;
            return true;
        }));
        if ($items !== []) {
            $groups[(string) $key] = ['label' => (string) $label, 'items' => $items];
        }
    } ?>
<section class="hero hero--audience hero--faq">
  <div class="container">
    <p class="eyebrow"><?= e(t('marketing.faq.eyebrow')) ?></p>
    <h1><?= e(t('marketing.faq.title')) ?></h1>
    <p class="lead"><?= e(t('marketing.faq.lead')) ?></p>
    <nav class="faq-topics" aria-label="<?= e(t('marketing.faq.topics_label')) ?>">
      <ul><?php foreach ($groups as $key => $g): ?><li><a href="#<?= e($key) ?>"><?= e($g['label']) ?> <span class="faq-topics__n"><?= count($g['items']) ?></span></a></li><?php endforeach; ?></ul>
    </nav>
  </div>
</section>
<section class="section"><div class="container faq-page">
  <?php foreach ($groups as $key => $g): ?>
    <section class="faq-group" id="<?= e($key) ?>" aria-labelledby="h-faq-<?= e($key) ?>">
      <h2 id="h-faq-<?= e($key) ?>"><?= e($g['label']) ?></h2>
      <?php view('partials/faq', ['items' => $g['items']]); ?>
    </section>
  <?php endforeach; ?>
  <aside class="faq-still">
    <h2><?= e(t('marketing.faq.still')) ?></h2>
    <p><?= e(t('marketing.faq.still_text')) ?></p>
    <p class="hero__actions"><a class="btn btn--primary" href="/contact"><?= e(t('marketing.faq.contact')) ?></a> <a class="btn btn--secondary" href="/help"><?= e(t('marketing.faq.help')) ?></a></p>
  </aside>
</div></section>
<?php });
