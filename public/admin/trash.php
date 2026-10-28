<?php
/** Papierkorb: gelöschte Seiten und Projekte wiederherstellen oder endgültig löschen */
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'restore') {
        // Wiederhergestellt wird als Entwurf, damit nichts ungeprüft online geht
        q("UPDATE entries SET deleted_at = NULL, status = 'draft' WHERE id = ? AND deleted_at IS NOT NULL", [$id]);
        flash('Wiederhergestellt (als Entwurf).');
        redirect(url('admin/edit.php?id=' . $id));
    }
    if ($action === 'delete') {
        q('DELETE FROM entries WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
        flash('Endgültig gelöscht.');
    }
    if ($action === 'empty') {
        q('DELETE FROM entries WHERE deleted_at IS NOT NULL');
        flash('Papierkorb geleert.');
    }
    redirect(url('admin/trash.php'));
}

$items = trashed_entries();

admin_head('Papierkorb', 'trash');
?>
<section class="panel narrow">
  <div class="panel__head">
    <h2>Gelöschte Seiten und Projekte</h2>
    <p class="hint">Sie sind nicht mehr auf der Website. Wiederhergestellte Einträge sind zuerst ein Entwurf. Bilder in der Mediathek bleiben immer erhalten.</p>
  </div>
  <?php if (!$items): ?>
    <p class="empty">Der Papierkorb ist leer.</p>
  <?php else: ?>
    <table class="simple-table">
      <thead><tr><th>Titel</th><th>Art</th><th>Gelöscht am</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><strong><?= e(tr($item['title'], 'de') ?: '(ohne Titel)') ?></strong></td>
            <td><?= $item['type'] === 'page' ? 'Seite' : 'Projekt' ?></td>
            <td><?= e(date('d.m.Y, H:i', strtotime($item['deleted_at']))) ?></td>
            <td class="actions">
              <form method="post" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <button class="btn btn--small" type="submit" name="action" value="restore">Wiederherstellen</button>
                <button class="btn btn--small btn--danger" type="submit" name="action" value="delete" data-confirm="«<?= e(tr($item['title'], 'de')) ?>» endgültig löschen? Das kann nicht rückgängig gemacht werden.">Endgültig löschen</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <form method="post">
      <?= csrf_field() ?>
      <button class="linkbtn linkbtn--danger" type="submit" name="action" value="empty" data-confirm="Alle <?= count($items) ?> Einträge endgültig löschen? Das kann nicht rückgängig gemacht werden.">Papierkorb leeren</button>
    </form>
  <?php endif; ?>
</section>
<?php admin_foot();
