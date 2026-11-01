<?php
/**
 * Vorlage: Projektseite
 * Layouts (im Editor wählbar):
 *   standard  Titel, Infos, dann Titelbild
 *   hero      Titelbild bildschirmbreit oben, Titel darunter
 *   minimal   kein Titelbild, nur Titel und Blöcke
 */
$cats = entry_categories($entry['id']);
// Auf der Projektseite nur ein ausdrücklich gewähltes Titelbild zeigen (sonst doppelt mit dem ersten Bild-Block)
$cover = $entry['layout'] !== 'minimal' ? media_get($entry['cover_id'], 'image') : null;
$meta = array_filter([
    t('year') => trim((string) ($entry['meta']['year'] ?? '')),
    t('client') => tr($entry['meta']['client'] ?? []),
    t('categories') => implode(', ', array_map(fn ($c) => tr($c['name']), $cats)),
], fn ($v) => $v !== '');
?>
<article class="entry entry--project layout-<?= e($entry['layout']) ?>">
  <?php if ($entry['layout'] === 'hero' && $cover): ?>
    <div class="hero parallax" style="--focus: <?= e($entry['meta']['cover_focus'] ?? '50% 50%') ?>"><?= img_tag($cover, '100vw', entry_title($entry), 'hero__img', false) ?></div>
  <?php endif; ?>

  <header class="entry-head w-wide">
    <h1 class="entry-title<?= style_class($entry, 'title_style', 'h1') ?>"><?= e(entry_title($entry)) ?></h1>
  </header>

  <?php
  // Reihenfolge: Titel, Einleitung (erster Block, wenn es eine ist), Projektinfos, dann die übrigen Blöcke
  $blocks = $entry['blocks'];
  $introBlocks = ($blocks[0]['type'] ?? '') === 'intro' ? [array_shift($blocks)] : [];
  ?>
  <?php if ($introBlocks): ?>
    <div class="blocks"><?= render_blocks($introBlocks) ?></div>
  <?php endif; ?>

  <?php // Projektinfos als Band: Jahr, Kunde, Kategorie nebeneinander, ohne Linien ?>
  <?php if ($meta && ($entry['meta']['show_info'] ?? true)): ?>
    <?php $infoStyle = isset(type_styles()[$entry['meta']['info_style'] ?? '']) ? $entry['meta']['info_style'] : 'caption'; ?>
    <div class="w-wide">
      <dl class="entry-meta t-<?= e($infoStyle) ?>" aria-label="<?= e(t('project_info')) ?>">
        <?php foreach ($meta as $label => $value): ?>
          <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </div>
  <?php endif; ?>

  <?php if ($entry['layout'] === 'standard' && $cover): ?>
    <section class="block w-wide">
      <figure class="media"><?= parallax_wrap(img_tag($cover, '(max-width: 1400px) 100vw, 1400px', entry_title($entry), '', false)) ?></figure>
    </section>
  <?php endif; ?>

  <div class="blocks">
    <?= render_blocks($blocks) ?>
  </div>

  <?php // Nächstes Projekt (automatisch, Reihenfolge wie in der Übersicht); die Linien zeichnen sich beim Erscheinen (site.js) ?>
  <?php if ($next = next_project($entry)): ?>
    <nav class="next-project" data-next-project aria-label="<?= e(t('next_project')) ?>">
      <a class="next-project__link" href="<?= e(entry_url($next)) ?>">
        <span class="next-project__label t-caption"><?= e(t('next_project')) ?></span>
        <span class="next-project__title t-h2"><?= e(entry_title($next)) ?> <span class="next-project__arrow" aria-hidden="true">→</span></span>
      </a>
    </nav>
  <?php endif; ?>
</article>
