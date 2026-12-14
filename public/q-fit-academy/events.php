<?php
/**
 * IQSkool — Q-fit Academy Event Hub (/q-fit-academy/events): upcoming events (default) and the archive of past events
 * (?view=archive), with each past event's Facebook photos and YouTube video when they have been added. Events come from
 * qf_events; nothing is invented — with no events the page says so.
 * Roles: public · Copy: lang/en/marketing.php (qfit.events) · Data: qf_events (migration 241)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$view = ($_GET['view'] ?? '') === 'archive' ? 'archive' : 'upcoming';
$ev = 'marketing.qfit.events';
public_page(['key' => 'qfit-events', 'title' => t("$ev.page.meta.title"), 'description' => t("$ev.page.meta.description")], function () use ($view, $ev): void { ?>
<section class="qfit-subhero"><div class="container">
  <p class="eyebrow"><a href="/q-fit-academy"><?= icon('belt') ?> Q-fit Academy</a> › <?= e(t("$ev.eyebrow")) ?></p>
  <h1><?= e(t("$ev.page.title")) ?></h1>
  <p class="lead"><?= e(t("$ev.page.lead")) ?></p>
</div></section>
<section class="section"><div class="container qfit-events-page">
  <nav class="qfit-switch" aria-label="<?= e(t("$ev.page.title")) ?>">
    <?php foreach (t_list("$ev.page.tabs") as $key => $label): ?>
      <a class="qfit-switch__tab" href="/q-fit-academy/events<?= $key === 'archive' ? '?view=archive' : '' ?>"<?= $key === $view ? ' aria-current="page"' : '' ?>><?= icon($key === 'archive' ? 'folder' : 'calendar') ?><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <h2 class="visually-hidden"><?= e(t("$ev.page.tabs.$view")) ?></h2>
  <?php view('partials/qfit-events', $view === 'archive'
      ? ['events' => qf_events_safe('archive', 50), 'empty' => t("$ev.page.archive_empty"), 'past' => true]
      : ['events' => qf_events_safe('upcoming', 50), 'empty' => t("$ev.empty")]); ?>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.qfit.hero_title'), 'text' => t('marketing.qfit.hero_text'), 'url' => '/q-fit-academy/register', 'label' => t('marketing.qfit.register_cta')]);
});
