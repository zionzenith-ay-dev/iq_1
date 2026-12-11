<?php
/**
 * IQSkool — newsletter link page (/newsletter?token=): explains the newsletter and shows a button to confirm the
 * sign-up or to unsubscribe. Opening the link changes nothing; only the button does (posts to
 * /handlers/newsletter-subscribe). Without a token it shows what the newsletter is and how to join from the footer.
 * Roles: public · Step 0.6 · Data: mkt_newsletter_subscribers
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
$token = (string) ($_GET['token'] ?? '');
$sub = $token !== '' ? site_safe(fn () => newsletter_find($token), null) : null;
// The footer's email box sends ?email= here so the visitor only has to tick the consent box.
$prefill = (string) (filter_var($_GET['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '');
public_page(['key' => 'newsletter', 'title' => t('marketing.newsletter.meta.title'), 'description' => t('marketing.newsletter.meta.description'), 'noindex' => $token !== ''],
    function () use ($token, $sub, $prefill): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e(t('marketing.newsletter.title')) ?></h1>
  <p class="lead"><?= e(t('marketing.newsletter.intro')) ?></p>
  <?php if ($token !== '' && $sub === null): ?>
    <?php view('partials/alert', ['type' => 'error', 'message' => t('marketing.newsletter.invalid')]); ?>
  <?php elseif ($sub !== null): ?>
    <p><?= e(t('marketing.newsletter.for', ['email' => $sub['email']])) ?></p>
    <form class="form" method="post" action="/handlers/newsletter-subscribe">
      <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
      <p class="form-actions">
        <?php if ($sub['status'] === 'pending'): ?><button class="btn btn--primary" type="submit" name="action" value="confirm"><?= e(t('marketing.newsletter.confirm')) ?></button><?php endif; ?>
        <?php if ($sub['status'] !== 'unsubscribed'): ?><button class="btn btn--secondary" type="submit" name="action" value="unsubscribe"><?= e(t('marketing.newsletter.unsubscribe')) ?></button>
        <?php else: ?><span class="muted"><?= e(t('marketing.newsletter.already_out')) ?></span><?php endif; ?>
      </p>
    </form>
  <?php else: ?>
    <form class="form" method="post" action="/handlers/newsletter-subscribe" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="subscribe"><input type="hidden" name="return" value="/newsletter">
      <?= bot_fields('newsletter') ?>
      <?php view('partials/field', ['name' => 'email', 'label' => t('marketing.newsletter.email'), 'type' => 'email', 'errors' => [], 'old' => ['email' => $prefill], 'required' => true, 'autocomplete' => 'email']); ?>
      <?php view('partials/form-field', ['name' => 'adult', 'label' => t('marketing.newsletter.consent'), 'type' => 'checkbox', 'errors' => [], 'old' => [], 'required' => true]); ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('marketing.newsletter.submit')) ?></button></p>
    </form>
  <?php endif; ?>
  <?php view('partials/checklist', ['items' => t_list('marketing.newsletter.promises')]); ?>
</div></section>
<?php });
