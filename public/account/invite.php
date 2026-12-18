<?php
/**
 * IQSkool — Invite someone (/account/invite): tick which products come first (StudyMate, MindGames, TechKids, Resource
 * Hub, EdNet), make the link and share it. The link holds only the product list. Roles: every signed-in adult
 * (children see a note) · PL-082 · Spec: includes/invite_functions.php · Copy: lang/en/invite.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/invite', function (array $user): void {
    $c = 'invite';
    if (!empty($user['is_child'])) {
        echo '<section class="panel"><p>' . e(t("$c.child_note")) . '</p></section>';
        return;
    }
    $picked = invite_products($_GET['for'] ?? null);
    $link = invite_url($picked); ?>
  <section class="panel inv-make">
    <h2 class="panel__title"><?= icon('gift') ?> <?= e(t("$c.page_title")) ?></h2>
    <p class="muted"><?= e(t("$c.page_lead")) ?></p>
    <form class="form" method="get" action="/account/invite">
      <fieldset class="inv-make__pick"><legend><?= e(t("$c.pick")) ?></legend>
        <?php foreach (array_keys(INVITE_PRODUCTS) as $k): ?>
        <label class="inv-make__opt"><input type="checkbox" name="for[]" value="<?= e($k) ?>"<?= in_array($k, $picked, true) ? ' checked' : '' ?>> <?= icon(INVITE_PRODUCTS[$k][1]) ?> <?= e(t("common.modules.$k.name")) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t("$c.make")) ?></button></div>
    </form>
    <h3 class="inv-make__label"><?= e(t("$c.your_link")) ?></h3>
    <div class="inv-make__link"><p class="code-box" data-copy-source><?= e($link) ?></p>
      <button class="btn btn--secondary btn--sm" type="button" data-copy data-copied-label="<?= e(t('common.share.copied')) ?>"><?= icon('link') ?> <?= e(t('common.share.copy')) ?></button>
      <?php view('partials/share', ['url' => $link, 'title' => t("$c.share_title")]); ?>
    </div>
  </section>
<?php });
