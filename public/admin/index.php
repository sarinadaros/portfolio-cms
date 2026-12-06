<?php
/** Übersicht: alle Seiten und Projekte, Reihenfolge per Ziehen */
require __DIR__ . '/_init.php';
require_login();

$pages = entries('page', false);
$projects = entries('project', false);
$map = entry_category_map();
$cats = categories_all();
$inMenu = array_column(menu_items(), 'entry_id');

$row = function (array $e) use ($map, $cats, $inMenu): string {
    $title = tr($e['title'], 'de') ?: '(ohne Titel)';
    $catNames = implode(', ', array_map(fn ($id) => tr($cats[$id]['name'] ?? [], 'de'), $map[$e['id']] ?? []));
    $flags = [];
    if ($e['type'] === 'page') {
        if ($e['slug'] === 'home') $flags[] = 'Startseite';
        if (in_array($e['id'], $inMenu, true)) $flags[] = 'Menü';
    } elseif ($catNames !== '') {
        $flags[] = $catNames;
    }
    $cover = $e['type'] === 'project' ? entry_thumb($e) : null;
    // In den Papierkorb (gleich wie im Editor unter «Aktionen»); die Startseite lässt sich nicht löschen
    $delete = $e['slug'] === 'home' && $e['type'] === 'page' ? '<span></span>'
        : '<form method="post" action="' . e(url('admin/edit.php?id=' . $e['id'])) . '" class="list__delete">'
            . csrf_field()
            . '<input type="hidden" name="action" value="delete">'
            . '<button type="submit" class="icon-btn icon-btn--danger" title="In den Papierkorb" aria-label="In den Papierkorb"'
            . ' data-confirm="«' . e($title) . '» in den Papierkorb verschieben? Auf der Website ist der Eintrag dann nicht mehr sichtbar.">✕</button>'
            . '</form>';
    return '<li class="list__row" draggable="true" data-id="' . $e['id'] . '">'
        . '<span class="handle" aria-hidden="true" title="Ziehen zum Sortieren">⋮⋮</span>'
        . ($e['type'] === 'project' ? '<span class="list__thumb">' . ($cover ? '<img src="' . e($cover['thumb']) . '" alt="">' : '') . '</span>' : '')
        . '<a class="list__title" href="' . e(url('admin/edit.php?id=' . $e['id'])) . '">' . e($title) . '</a>'
        . '<span class="list__meta">' . e(implode(' · ', $flags)) . '</span>'
        . '<span class="badge badge--' . e($e['status']) . '">' . ($e['status'] === 'published' ? 'Online' : 'Entwurf') . '</span>'
        . '<span class="list__date">' . e(date('d.m.Y', strtotime($e['updated_at']))) . '</span>'
        . $delete
        . '</li>';
};

admin_head('Übersicht', 'overview');
?>
<div class="overview">
  <?php // Header zuoberst (wie auf der Website), Footer zuunterst: kurze Zusammenfassung, bearbeitet wird auf der eigenen Seite ?>
  <?php $logoMedia = media_get((int) setting('logo_id'), 'image'); ?>
  <section class="panel" id="header" data-open>
    <div class="panel__head">
      <h2>Header</h2>
      <a class="btn btn--small" href="<?= e(url('admin/menu.php')) ?>">Bearbeiten</a>
    </div>
    <p class="overview__summary"><?= e($logoMedia ? 'Logo' : setting('site_title')) ?> · Menü: <?= e(implode(' · ', array_column(menu_links(), 'label')) ?: 'leer') ?></p>
  </section>

  <section class="panel" id="seiten">
    <div class="panel__head">
      <h2>Seiten <span class="count"><?= count($pages) ?></span></h2>
      <a class="btn btn--small" href="<?= e(url('admin/new.php?type=page')) ?>">+ Neue Seite</a>
      <p class="hint">Ziehen ändert die Reihenfolge hier in der Übersicht. Menü und Footer stellst du unter «Header» und «Footer» zusammen.</p>
    </div>
    <ul class="list" data-sortable="page"><?php foreach ($pages as $p) echo $row($p); ?></ul>
  </section>

  <section class="panel" id="projekte">
    <div class="panel__head">
      <h2>Projekte <span class="count"><?= count($projects) ?></span></h2>
      <?php // «+ Neues Projekt» klappt die Vorlagen auf; ein Klick legt das Projekt an und öffnet den Editor ?>
      <details class="sidebar__new" data-close-outside>
        <summary class="btn btn--small">+ Neues Projekt</summary>
        <form class="sidebar__menu" method="post" action="<?= e(url('admin/new.php?type=project')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="project">
          <input type="hidden" name="quick" value="1">
          <button type="submit" name="template" value="0">Leer</button>
          <?php foreach (q("SELECT id, name FROM templates WHERE type = 'project' ORDER BY name")->fetchAll() as $tpl): ?>
            <button type="submit" name="template" value="<?= (int) $tpl['id'] ?>"><?= e($tpl['name']) ?></button>
          <?php endforeach; ?>
        </form>
      </details>
      <p class="hint">Ziehen ändert die Reihenfolge auf der Website. ✕ verschiebt ein Projekt in den Papierkorb (dort wiederherstellbar).</p>
    </div>
    <?php if ($projects): ?>
      <ul class="list" data-sortable="project"><?php foreach ($projects as $p) echo $row($p); ?></ul>
    <?php else: ?>
      <p class="empty">Noch keine Projekte. Oben rechts auf <strong>+ Neues Projekt</strong> klicken.</p>
    <?php endif; ?>
  </section>

  <?php // Footer: kurze Zusammenfassung wie im Editor, bearbeitet wird auf der eigenen Seite ?>
  <section class="panel" id="footer" data-open>
    <div class="panel__head">
      <h2>Footer</h2>
      <a class="btn btn--small" href="<?= e(url('admin/footer.php')) ?>">Bearbeiten</a>
    </div>
    <p class="overview__summary"><?= e(implode(' · ', array_map(fn ($b) => block_label($b['type']), footer_blocks())) ?: 'leer') ?></p>
  </section>
</div>
<?php admin_foot();
