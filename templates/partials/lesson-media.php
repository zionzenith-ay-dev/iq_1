<?php
/**
 * Lesson files (PL-086): pictures, video, audio, PDFs and links that support a lesson. Rendered only when the lesson
 * lists media (lesson_media() keeps only files that exist), so lessons without media stay uncluttered.
 * Vars: $media (lesson_media()), $id? (heading id, default 'lesson-files')
 */
declare(strict_types=1);
if ($media === []) {
    return;
}
$hid = $id ?? 'lesson-files';
$icons = ['image' => 'palette', 'video' => 'video', 'audio' => 'play', 'pdf' => 'file', 'link' => 'link'];
?>
<section class="lesson-files" aria-labelledby="<?= e($hid) ?>">
  <h3 class="lesson-files__title" id="<?= e($hid) ?>"><?= icon('folder') ?> <?= e(t('learner.lesson_files')) ?> <small><?= e(t('learner.lesson_files_n', ['n' => count($media)])) ?></small></h3>
  <div class="lesson-files__grid">
    <?php foreach ($media as $m): ?>
      <figure class="lesson-file lesson-file--<?= e($m['type']) ?>">
        <?php if ($m['type'] === 'image'): ?>
          <a class="lesson-file__img" href="<?= e($m['src']) ?>" target="_blank" rel="noopener"><img src="<?= e($m['src']) ?>" alt="<?= e($m['title']) ?>" loading="lazy" decoding="async" width="640" height="400"></a>
        <?php elseif ($m['type'] === 'video'): ?>
          <video class="lesson-file__player" controls preload="metadata" src="<?= e($m['src']) ?>"><a href="<?= e($m['src']) ?>"><?= e($m['title']) ?></a></video>
        <?php elseif ($m['type'] === 'audio'): ?>
          <audio class="lesson-file__player" controls preload="none" src="<?= e($m['src']) ?>"><a href="<?= e($m['src']) ?>"><?= e($m['title']) ?></a></audio>
        <?php endif; ?>
        <figcaption class="lesson-file__cap">
          <span class="lesson-file__kind"><?= icon($icons[$m['type']] ?? 'file') ?> <?= e(t('learner.lesson_file_type.' . $m['type'])) ?></span>
          <strong><?= e($m['title']) ?></strong>
          <?php if ($m['caption'] !== ''): ?><span class="muted"><?= e($m['caption']) ?></span><?php endif; ?>
          <?php if (in_array($m['type'], ['pdf', 'link'], true)): ?><a class="btn btn--secondary btn--sm" href="<?= e($m['src']) ?>"<?= $m['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e(t($m['type'] === 'pdf' ? 'learner.lesson_file_open_pdf' : 'learner.lesson_file_open_link')) ?></a>
          <?php elseif ($m['type'] === 'image'): ?><a href="<?= e($m['src']) ?>" target="_blank" rel="noopener"><?= e(t('learner.lesson_file_full')) ?></a><?php endif; ?>
        </figcaption>
      </figure>
    <?php endforeach; ?>
  </div>
</section>
