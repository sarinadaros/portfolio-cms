<?php
/** Vorlage: normale Seite */
// Ohne sichtbaren Titel wird die erste Überschrift zur Hauptüberschrift (h1)
$GLOBALS['need_h1'] = !$entry['show_title'];
?>
<article class="entry entry--page layout-<?= e($entry['layout']) ?>">
  <?php if ($entry['show_title']): ?>
    <header class="entry-head w-wide" data-reveal>
      <h1 class="entry-title"><?= e(entry_title($entry)) ?></h1>
      <?php if (tr($entry['intro']) !== ''): ?><p class="entry-intro"><?= nl2br(e(tr($entry['intro']))) ?></p><?php endif; ?>
    </header>
  <?php elseif (tr($entry['intro']) !== ''): ?>
    <header class="entry-head w-wide" data-reveal>
      <p class="entry-intro"><?= nl2br(e(tr($entry['intro']))) ?></p>
    </header>
  <?php endif; ?>

  <?php if ($entry['layout'] === 'hero' && $entry['cover_id'] && ($cover = media_get($entry['cover_id']))): ?>
    <div class="hero" data-reveal><?= img_tag($cover, '100vw', '', 'hero__img', false) ?></div>
  <?php endif; ?>

  <div class="blocks">
    <?= render_blocks($entry['blocks']) ?>
  </div>
</article>
