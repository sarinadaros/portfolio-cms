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
    $cover = $e['type'] === 'project' ? entry_cover($e) : null;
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
  <section class="panel">
    <div class="panel__head">
      <h2>Seiten <span class="count"><?= count($pages) ?></span></h2>
      <p class="hint">Ziehen ändert die Reihenfolge hier in der Übersicht. Menü und Footer stellst du unter «Header» und «Footer» zusammen.</p>
    </div>
    <ul class="list" data-sortable="page"><?php foreach ($pages as $p) echo $row($p); ?></ul>
  </section>

  <section class="panel">
    <div class="panel__head">
      <h2>Projekte <span class="count"><?= count($projects) ?></span></h2>
      <p class="hint">Ziehen ändert die Reihenfolge auf der Website. ✕ verschiebt ein Projekt in den Papierkorb (dort wiederherstellbar).</p>
    </div>
    <?php if ($projects): ?>
      <ul class="list" data-sortable="project"><?php foreach ($projects as $p) echo $row($p); ?></ul>
    <?php else: ?>
      <p class="empty">Noch keine Projekte. Links bei «Projekte» auf <strong>+ Neu</strong> klicken.</p>
    <?php endif; ?>
  </section>
</div>
<?php admin_foot();
