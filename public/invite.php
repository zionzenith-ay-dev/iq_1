<?php
/**
 * IQSkool — Invite page (/invite?for=studymate,mindgames): the products the inviter ticked come first as "Suggested
 * for you", then the rest, with Start free. The link carries no name or account (includes/invite_functions.php).
 * Roles: public · PL-082 · Copy: lang/en/invite.php
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$items = invite_order(invite_products($_GET['for'] ?? null));

public_page(['key' => 'invite', 'title' => t('invite.meta.title'), 'description' => t('invite.meta.description'), 'noindex' => true], function () use ($items): void { $c = 'invite'; ?>
<section class="section inv"><div class="container">
  <header class="pv2-head">
    <p class="pv2-eyebrow"><?= e(t("$c.eyebrow")) ?></p>
    <h1><?= e(t("$c.title")) ?></h1>
    <p class="pv2-lead"><?= e(t("$c.lead")) ?></p>
  </header>
  <?php foreach ([true, false] as $prio): $group = array_filter($items, fn ($i) => $i['priority'] === $prio); if ($group === []) { continue; } ?>
  <h2 class="inv__heading"><?= e(t($prio ? "$c.priority" : "$c.also")) ?></h2>
  <ul class="inv__grid<?= $prio ? ' inv__grid--priority' : '' ?>">
    <?php foreach ($group as $i): ?>
    <li class="inv-card inv-card--<?= e($i['key']) ?>">
      <span class="inv-card__icon"><?= icon($i['icon']) ?></span>
      <h3><?= e(t('common.modules.' . $i['key'] . '.name')) ?></h3>
      <p class="inv-card__tag"><?= e(t('common.modules.' . $i['key'] . '.tagline')) ?></p>
      <p class="muted"><?= e(t('common.modules.' . $i['key'] . '.description')) ?></p>
      <a class="btn btn--<?= $prio ? 'primary' : 'secondary' ?> btn--sm" href="<?= e($i['href']) ?>"><?= e(t("$c.open")) ?></a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endforeach; ?>
  <p class="cur-cta"><a class="btn btn--primary btn--lg" href="/start"><?= e(t("$c.start")) ?></a> <a class="btn btn--secondary btn--lg" href="/pricing-v2"><?= e(t("$c.prices")) ?></a></p>
</div></section>
<?php });
