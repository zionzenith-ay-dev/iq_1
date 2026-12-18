<?php
/**
 * Pagination for server-rendered lists. Vars: $page (1-based), $pages (total), $url (base URL, may carry a query),
 * $param? (query name, default "page"), $label? (nav label). Shows previous/next and a window of page numbers with
 * gaps; the current page has aria-current. Renders nothing for a single page. Step 0.5
 */
declare(strict_types=1);
$pages = max(1, (int) $pages);
$page = max(1, min($pages, (int) $page));
if ($pages <= 1) {
    return;
}
$param ??= 'page';
$link = static function (int $n) use ($url, $param): string {
    $parts = parse_url($url);
    parse_str($parts['query'] ?? '', $q);
    unset($q[$param]);
    if ($n > 1) {
        $q[$param] = $n;
    }
    return ($parts['path'] ?? '') . ($q !== [] ? '?' . http_build_query($q) : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
};
$show = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], fn ($n) => $n >= 1 && $n <= $pages));
sort($show);
?>
<nav class="pagination" aria-label="<?= e($label ?? t('common.pagination.label')) ?>">
  <ul>
    <li><?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>" rel="prev"><?= e(t('common.pagination.previous')) ?></a><?php else: ?><span class="pagination__disabled" aria-disabled="true"><?= e(t('common.pagination.previous')) ?></span><?php endif; ?></li>
    <?php $prev = 0; foreach ($show as $n): ?>
      <?php if ($n - $prev > 1): ?><li class="pagination__gap" aria-hidden="true">…</li><?php endif; $prev = $n; ?>
      <li><?php if ($n === $page): ?><span aria-current="page"><span class="visually-hidden"><?= e(t('common.pagination.page')) ?> </span><?= e($n) ?></span><?php else: ?><a href="<?= e($link($n)) ?>"><span class="visually-hidden"><?= e(t('common.pagination.page')) ?> </span><?= e($n) ?></a><?php endif; ?></li>
    <?php endforeach; ?>
    <li><?php if ($page < $pages): ?><a href="<?= e($link($page + 1)) ?>" rel="next"><?= e(t('common.pagination.next')) ?></a><?php else: ?><span class="pagination__disabled" aria-disabled="true"><?= e(t('common.pagination.next')) ?></span><?php endif; ?></li>
  </ul>
</nav>
