<?php /** IQSkool — Help article (/help/article?slug=). Roles: public · Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$slug = (string) ($_GET['slug'] ?? '');
$article = t_list('help.articles')[$slug] ?? null;
if ($article === null) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
public_page(['key' => 'help-article', 'title' => $article['title'] . ' — ' . t('help.title') . ' | IQSkool', 'description' => $article['body'][0]], function () use ($article): void { ?>
<section class="section"><div class="container prose">
  <?php view('partials/breadcrumbs', ['items' => [[t('help.title'), '/help'], [$article['title']]]]); ?>
  <h1><?= e($article['title']) ?></h1>
  <?php foreach ($article['body'] as $p): ?><p><?= money_text($p) ?></p><?php endforeach; ?>
  <?php if ($article['category'] === 'safety' && ($me = current_user()) !== null): view('partials/report-concern', ['return' => '/help/article?slug=' . rawurlencode((string) $_GET['slug']), 'child' => !empty($me['is_child'])]); endif; ?>
  <div class="card card--feature"><p><strong><?= e(t('help.helpful')) ?></strong></p><a class="btn btn--secondary" href="/contact?topic=support"><?= e(t('common.actions.contact_us')) ?></a></div>
</div></section>
<?php });
