<?php /** IQSkool — Blog (/blog). Posts arrive with the content team; empty state until then. Roles: public · Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

public_page(['key' => 'blog', 'title' => t('marketing.blog.meta.title'), 'description' => t('marketing.blog.meta.description')], function (): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e(t('marketing.blog.title')) ?></h1>
  <?php view('partials/empty-state', ['text' => t('marketing.blog.empty'), 'url' => '/contact?topic=waitlist', 'label' => t('common.nav.waitlist')]); ?>
</div></section>
<?php });
