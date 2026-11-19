<?php
/**
 * IQSkool — Reader (/library/read?item=&ch=): one chapter at a time with contents, read-aloud for younger bands and "Try it"
 * questions with answers to reveal; the furthest chapter is saved. Roles: learner · Step 2.7 · Spec: includes/resourcehub_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/library/read', function (array $user): void {
    $profile = current_learner_profile();
    $item = $profile ? rh_library_item($profile, (string) ($_GET['item'] ?? '')) : null;
    $book = $item ? rh_book($item) : null;
    if ($book === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('learner.library_not_found')) . '</p><a class="btn btn--secondary" href="/library">' . e(t('learner.reader_back')) . '</a></section>';
        return;
    }
    $n = count($book['chapters']);
    $ch = max(0, min($n - 1, (int) ($_GET['ch'] ?? 0)));
    rh_record_reading($profile, $item, $ch, $n);
    $c = $book['chapters'][$ch];
    $url = fn (int $i): string => '/library/read?item=' . rawurlencode($item['slug']) . '&ch=' . $i; ?>
  <section class="panel" id="reader">
    <?php view('partials/band-theme', ['target' => '#reader-text']); ?>
    <p class="eyebrow"><a href="/library"><?= e(t('learner.reader_back')) ?></a> · <?= e($book['title']) ?></p>
    <h2 class="panel__title"><?= e($c['title']) ?></h2><p class="muted"><small><?= e(t('learner.reader_chapter', ['n' => $ch + 1, 'total' => $n])) ?></small></p>
    <div id="reader-text" class="prose"><?php foreach ($c['body'] as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div>
    <?php if (!empty($c['try'])): ?><h3><?= e(t('learner.reader_try')) ?></h3>
      <ol><?php foreach ($c['try'] as $q): ?><li><p><?= e($q['q']) ?></p><details><summary><?= e(t('learner.reader_show')) ?></summary><p><?= e($q['a']) ?></p></details></li><?php endforeach; ?></ol><?php endif; ?>
    <?php if ($ch === $n - 1): ?><p class="alert alert--success" role="status"><?= e(t('learner.reader_done')) ?></p><?php endif; ?>
    <p class="form-actions"><?php if ($ch > 0): ?><a class="btn btn--secondary" href="<?= e($url($ch - 1)) ?>"><?= e(t('learner.reader_prev')) ?></a><?php endif; ?>
      <?php if ($ch < $n - 1): ?><a class="btn btn--primary" href="<?= e($url($ch + 1)) ?>"><?= e(t('learner.reader_next')) ?></a><?php endif; ?></p>
    <details><summary><?= e(t('learner.reader_contents')) ?></summary><ol><?php foreach ($book['chapters'] as $i => $x): ?>
      <li><a href="<?= e($url($i)) ?>"<?= $i === $ch ? ' aria-current="page"' : '' ?>><?= e($x['title']) ?></a></li><?php endforeach; ?></ol></details>
  </section>
<?php });
