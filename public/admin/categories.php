<?php
/** Kategorien (Tags) für Projekte: einmal anlegen, dann im Projekt auswählen */
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $name = clean_tr(['de' => $_POST['name_de'] ?? '', 'en' => $_POST['name_en'] ?? '']);
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'create' || $action === 'update') {
        if ($name['de'] === '') {
            flash('Bitte einen Namen eingeben.', 'error');
            redirect(url('admin/categories.php'));
        }
        $slug = slugify($name['de']);
        $base = $slug;
        $n = 2;
        while ((int) q('SELECT COUNT(*) FROM categories WHERE slug = ? AND id != ?', [$slug, $id])->fetchColumn() > 0) {
            $slug = $base . '-' . $n++;
        }
        if ($action === 'create') {
            q('INSERT INTO categories (name, slug) VALUES (?, ?)', [to_json($name), $slug]);
            flash('Kategorie «' . $name['de'] . '» angelegt.');
        } else {
            q('UPDATE categories SET name = ?, slug = ? WHERE id = ?', [to_json($name), $slug, $id]);
            flash('Kategorie gespeichert.');
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM categories WHERE id = ?', [$id]);
        flash('Kategorie gelöscht. Die Projekte bleiben erhalten.');
    }
    redirect(url('admin/categories.php'));
}

$counts = [];
foreach (q('SELECT category_id, COUNT(*) AS n FROM entry_categories GROUP BY category_id')->fetchAll() as $row) {
    $counts[(int) $row['category_id']] = (int) $row['n'];
}
$en = en_enabled();

admin_head('Kategorien', 'categories');
?>
<section class="panel narrow">
  <div class="panel__head">
    <h2>Kategorien <span class="count"><?= count(categories_all()) ?></span></h2>
    <?php // «+ Neue Kategorie» rechts im Titel, gleich wie «+ Neue Seite» in der Übersicht; klappt ein kleines Feld auf ?>
    <details class="sidebar__new" data-close-outside>
      <summary class="btn btn--small">+ Neue Kategorie</summary>
      <form method="post" class="new-pop">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <input type="text" name="name_de" placeholder="z. B. Motion Design" required aria-label="Name">
        <?php if ($en): ?><input type="text" name="name_en" placeholder="English (optional)" aria-label="Name Englisch"><?php endif; ?>
        <button class="btn btn--primary btn--small" type="submit">Anlegen</button>
      </form>
    </details>
    <p class="hint">Alphabetisch sortiert. Im Projekt wählst du sie per Klick aus.</p>
  </div>
  <?php if (!categories_all()): ?>
    <p class="empty">Noch keine Kategorien.</p>
  <?php else: ?>
    <table class="simple-table">
      <thead><tr><th>Name</th><th>Projekte</th><th></th></tr></thead>
      <tbody>
        <?php foreach (categories_all() as $cat): ?>
          <tr>
            <td>
              <form method="post" class="inline-form" id="cat-<?= $cat['id'] ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                <input type="text" class="input-quiet" name="name_de" value="<?= e($cat['name']['de'] ?? '') ?>" required aria-label="Name">
                <?php // Englisch ausgeschaltet: vorhandenen englischen Namen unsichtbar mitschicken, damit er nicht verloren geht ?>
                <input type="<?= $en ? 'text' : 'hidden' ?>" class="input-quiet" name="name_en" value="<?= e($cat['name']['en'] ?? '') ?>" placeholder="English" aria-label="Name Englisch">
              </form>
            </td>
            <td><?= $counts[$cat['id']] ?? 0 ?></td>
            <td class="actions">
              <button class="btn btn--small" type="submit" form="cat-<?= $cat['id'] ?>">Speichern</button>
              <form method="post" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                <button class="btn btn--small btn--ghost btn--danger" type="submit" data-confirm="Kategorie «<?= e($cat['name']['de'] ?? '') ?>» löschen?">Löschen</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
<?php admin_foot();
