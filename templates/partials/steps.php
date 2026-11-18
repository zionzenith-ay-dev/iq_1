<?php /** Numbered steps. Vars: $items = [['title','text'?] | string, …] */ declare(strict_types=1); ?>
<ol class="steps">
  <?php foreach ($items as $i => $item): $item = is_array($item) ? $item : ['title' => $item]; ?>
    <li class="steps__item"><span class="steps__num" aria-hidden="true"><?= $i + 1 ?></span>
      <div><strong><?= e($item['title']) ?></strong><?php if (($item['text'] ?? '') !== ''): ?><p class="muted"><?= e($item['text']) ?></p><?php endif; ?></div></li>
  <?php endforeach; ?>
</ol>
