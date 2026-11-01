<?php
/** Vorlage: normale Seite */
// Ohne sichtbaren Titel wird die erste Überschrift zur Hauptüberschrift (h1)
$GLOBALS['need_h1'] = !$entry['show_title'];
?>
<article class="entry entry--page layout-<?= e($entry['layout']) ?>">
  <?php if ($entry['show_title']): ?>
    <header class="entry-head w-wide">
      <h1 class="entry-title<?= style_class($entry, 'title_style', 'h1') ?>"><?= e(entry_title($entry)) ?></h1>
    </header>
  <?php endif; ?>

  <?php if ($entry['layout'] === 'hero' && $entry['cover_id'] && ($cover = media_get($entry['cover_id']))): ?>
    <div class="hero parallax" style="--focus: <?= e($entry['meta']['cover_focus'] ?? '50% 50%') ?>"><?= img_tag($cover, '100vw', '', 'hero__img', false) ?></div>
  <?php endif; ?>

  <?php
  // Blöcke zuerst erzeugen: Danach wissen wir, ob eine Überschrift zur H1 geworden ist
  $blocksHtml = render_blocks($entry['blocks']);
  ?>
  <?php if (!empty($GLOBALS['need_h1'])): ?>
    <?php // Keine sichtbare H1 auf der Seite: Titel unsichtbar als H1 (für Google und Screenreader) ?>
    <h1 class="sr-only"><?= e(entry_title($entry)) ?></h1>
  <?php endif; ?>

  <div class="blocks">
    <?= $blocksHtml ?>
  </div>
</article>
