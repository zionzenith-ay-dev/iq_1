<?php
/** IQSkool — shared error page body (included, not a URL). Expects $errorCode. No database calls beyond the header. */
declare(strict_types=1);

public_page(['key' => 'error', 'title' => t("common.errors.$errorCode.title") . ' | IQSkool', 'noindex' => true], function () use ($errorCode): void { ?>
<section class="section"><div class="container prose">
  <p class="eyebrow"><?= e($errorCode) ?></p>
  <h1><?= e(t("common.errors.$errorCode.title")) ?></h1>
  <p class="lead"><?= e(t("common.errors.$errorCode.text")) ?></p>
  <p><a class="btn btn--primary" href="/"><?= e(t('common.actions.back_home')) ?></a> <a class="btn btn--secondary" href="/search"><?= e(t('common.actions.search')) ?></a></p>
  <?php if (in_array($errorCode, ['500', '503'], true)): ?><p class="muted"><?= e(t('common.errors.reference', ['id' => request_id()])) ?></p><?php endif; ?>
  <?php if (!empty($GLOBALS['iqs_error_detail'])): /* local and staging with APP_DEBUG only: what went wrong, for the developer */ ?>
  <pre class="error-detail"><?= e($GLOBALS['iqs_error_detail']) ?></pre>
  <p class="muted"><?= e(t('common.errors.dev_hint')) ?></p>
  <?php endif; ?>
</div></section>
<?php });
