<?php
/** Vorlagen: fertige Block-Abfolgen für neue Seiten und Projekte */
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $type = ($_POST['type'] ?? '') === 'page' ? 'page' : 'project';
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('Bitte einen Namen eingeben.', 'error');
        redirect(url('admin/templates.php'));
    }
    q('INSERT INTO templates (name, type, layout, blocks, created_at) VALUES (?, ?, ?, ?, ?)', [$name, $type, 'standard', '[]', now()]);
    redirect(url('admin/edit.php?template=' . db()->lastInsertId()));
}

$templates = q('SELECT * FROM templates ORDER BY type DESC, name COLLATE NOCASE')->fetchAll();

admin_head('Vorlagen', 'templates');
?>
<section class="panel narrow">
  <div class="panel__head">
    <h2>Vorlagen <span class="count"><?= count($templates) ?></span></h2>
    <?php // «+ Neue Vorlage» rechts im Titel, gleich wie bei den Kategorien; klappt ein kleines Feld auf ?>
    <details class="sidebar__new" data-close-outside>
      <summary class="btn btn--small">+ Neue Vorlage</summary>
      <form method="post" class="new-pop">
        <?= csrf_field() ?>
        <input type="text" name="name" placeholder="z. B. Projekt: Fotografie" required aria-label="Name">
        <select name="type" aria-label="Für">
          <option value="project">für Projekte</option>
          <option value="page">für Seiten</option>
        </select>
        <button class="btn btn--primary btn--small" type="submit">Anlegen und bearbeiten</button>
      </form>
    </details>
    <p class="hint">Beim Anlegen einer neuen Seite oder eines Projekts wählst du eine Vorlage. Änderungen an Vorlagen betreffen nur neue Einträge. Neue Vorlage auch im Editor einer Seite: «Als Vorlage speichern».</p>
  </div>
  <?php if (!$templates): ?>
    <p class="empty">Noch keine Vorlagen.</p>
  <?php else: ?>
    <table class="simple-table">
      <thead><tr><th>Name</th><th>Für</th><th>Blöcke</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($templates as $tpl): ?>
          <?php $types = array_map(fn ($b) => block_label($b['type']), json_decode_array($tpl['blocks'])); ?>
          <tr>
            <td><a href="<?= e(url('admin/edit.php?template=' . $tpl['id'])) ?>"><strong><?= e($tpl['name']) ?></strong></a></td>
            <td><?= $tpl['type'] === 'page' ? 'Seiten' : 'Projekte' ?></td>
            <td class="hint" style="margin:0"><?= e(implode(' · ', $types) ?: '–') ?></td>
            <td class="actions"><a class="btn btn--small" href="<?= e(url('admin/edit.php?template=' . $tpl['id'])) ?>">Bearbeiten</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
<?php admin_foot();
