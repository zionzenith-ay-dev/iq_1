<?php
/**
 * IQSkool — LOCAL ONLY fake identity provider (/dev/oauth) for testing social sign-in without real keys.
 * Enabled only when APP_ENV=local and AUTH_DEVMOCK=1; otherwise 404. Returns a signed, 2-minute code to the callback.
 * Step 0.7 · docs/local-setup.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (!isset(oauth_providers()['devmock'])) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
$state = (string) ($_GET['state'] ?? '');
if (isset($_GET['email'])) {
    $code = oauth_devmock_code((string) $_GET['email'], (string) ($_GET['name'] ?? 'Dev User'), isset($_GET['verified']));
    redirect('/auth/oauth/callback?provider=devmock&code=' . rawurlencode($code) . '&state=' . rawurlencode($state));
}
auth_page(['key' => 'dev-oauth', 'title' => t('auth.dev.title'), 'aside' => 'none'], function () use ($state): void { ?>
  <h1><?= e(t('auth.dev.title')) ?></h1>
  <p class="muted"><?= e(t('auth.dev.lead')) ?></p>
  <form class="form" method="get" action="/dev/oauth">
    <input type="hidden" name="state" value="<?= e($state) ?>">
    <?php view('partials/field', ['name' => 'email', 'label' => t('auth.dev.email'), 'type' => 'email', 'errors' => [], 'old' => ['email' => 'new.parent@example.test'], 'required' => true]); ?>
    <?php view('partials/field', ['name' => 'name', 'label' => t('auth.dev.name'), 'errors' => [], 'old' => ['name' => 'Ada Parent'], 'required' => true]); ?>
    <label class="check"><input type="checkbox" name="verified" value="1" checked><span><?= e(t('auth.dev.verified')) ?></span></label>
    <button class="btn btn--primary" type="submit"><?= e(t('auth.dev.submit')) ?></button>
  </form>
<?php });
