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

// Nächstes Projekt (am Ende wieder von vorne)
$all = entries('project');
$next = null;
foreach ($all as $i => $p) {
    if ($p['id'] === $entry['id']) {
        $next = $all[($i + 1) % count($all)] ?? null;
        break;
    }
}
if ($next && $next['id'] === $entry['id']) {
    $next = null;
}
?>
<article class="entry entry--project layout-<?= e($entry['layout']) ?>">
  <?php if ($entry['layout'] === 'hero' && $cover): ?>
    <div class="hero"><?= img_tag($cover, '100vw', entry_title($entry), 'hero__img', false) ?></div>
  <?php endif; ?>

  <header class="entry-head w-wide">
    <h1 class="entry-title<?= style_class($entry, 'title_style', 'h1') ?>"><?= e(entry_title($entry)) ?></h1>
  </header>

  <?php // Links die Projektinfos (bleiben beim Scrollen stehen), rechts Titelbild und Blöcke. Auf dem Handy untereinander. ?>
  <div class="project-layout<?= $meta ? '' : ' project-layout--no-info' ?>">
    <?php if ($meta): ?>
      <?php $infoStyle = isset(type_styles()[$entry['meta']['info_style'] ?? '']) ? $entry['meta']['info_style'] : 'caption'; ?>
      <aside class="project-aside" aria-label="<?= e(t('project_info')) ?>">
        <dl class="entry-meta t-<?= e($infoStyle) ?>">
          <?php foreach ($meta as $label => $value): ?>
            <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </aside>
    <?php endif; ?>

    <div class="project-content">
      <?php if ($entry['layout'] === 'standard' && $cover): ?>
        <section class="block w-wide">
          <figure class="media"><?= img_tag($cover, '(max-width: 1400px) 75vw, 1050px', entry_title($entry), '', false) ?></figure>
        </section>
      <?php endif; ?>

      <div class="blocks">
        <?= render_blocks($entry['blocks']) ?>
      </div>
    </div>
  </div>

  <?php if ($next): ?>
    <nav class="next-project w-wide">
      <a href="<?= e(entry_url($next)) ?>">
        <span class="next-project__label"><?= e(t('next_project')) ?></span>
        <span class="next-project__title"><?= e(entry_title($next)) ?> →</span>
      </a>
    </nav>
  <?php endif; ?>
</article>
