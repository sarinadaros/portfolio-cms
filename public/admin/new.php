<?php
/** Neue Seite / neues Projekt anlegen, wahlweise aus einer Vorlage */
require __DIR__ . '/_init.php';
require_login();

$type = ($_GET['type'] ?? $_POST['type'] ?? '') === 'page' ? 'page' : 'project';
$label = $type === 'page' ? 'Seite' : 'Projekt';
$templates = q('SELECT * FROM templates WHERE type = ? ORDER BY name', [$type])->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // Aus der Sidebar (Projekte → + Neu) kommt kein Titel: dann «Neues Projekt», im Editor änderbar
    $title = trim((string) ($_POST['title'] ?? ''));
    if ($title === '' && !empty($_POST['quick'])) {
        $title = $type === 'project' ? 'Neues Projekt' : 'Neue Seite';
    }
    if ($title === '') {
        $error = 'Bitte einen Titel eingeben.';
    } else {
        $blocks = [];
        $layout = $type === 'page' ? 'minimal' : 'standard';
        $tid = (int) ($_POST['template'] ?? 0);
        if ($tid) {
            $tpl = q('SELECT * FROM templates WHERE id = ? AND type = ?', [$tid, $type])->fetch();
            if ($tpl) {
                // Neue Block-IDs, damit Kopien unabhängig sind
                $blocks = array_map(function ($b) {
                    $b['id'] = bin2hex(random_bytes(4));
                    return $b;
                }, json_decode_array($tpl['blocks']));
                $layout = $tpl['layout'];
            }
        }
        // Einleitung immer als ersten Block (ausser die Vorlage beginnt schon damit)
        if (($blocks[0]['type'] ?? '') !== 'intro') {
            array_unshift($blocks, intro_block());
        }

        $position = (int) q('SELECT COALESCE(MAX(position), -1) + 1 FROM entries WHERE type = ?', [$type])->fetchColumn();
        if ($type === 'project') {
            // Neue Projekte zuoberst
            q("UPDATE entries SET position = position + 1 WHERE type = 'project'");
            $position = 0;
        }
        q('INSERT INTO entries (type, slug, title, blocks, layout, status, position, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $type, unique_slug($type, $title), to_json(['de' => $title, 'en' => '']), to_json($blocks), $layout, 'draft', $position, now(), now(),
        ]);
        flash($label . ' angelegt. Es ist noch ein Entwurf.');
        redirect(url('admin/edit.php?id=' . db()->lastInsertId()));
    }
}

admin_head('Neue ' . ($type === 'page' ? 'Seite' : 'Projekt'), '');
?>
<form class="panel narrow" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="type" value="<?= e($type) ?>">
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <label class="field">
    <span class="field__label">Titel</span>
    <input type="text" name="title" required autofocus placeholder="<?= $type === 'page' ? 'z. B. Über mich' : 'z. B. Kampagne Null-Toleranz' ?>">
  </label>

  <fieldset class="field">
    <legend class="field__label">Vorlage</legend>
    <div class="choice-grid">
      <label class="choice">
        <input type="radio" name="template" value="0" checked>
        <span><strong>Leer</strong><small>Nur mit Einleitung beginnen</small></span>
      </label>
      <?php foreach ($templates as $tpl): ?>
        <?php $types = array_map(fn ($b) => block_label($b['type']), json_decode_array($tpl['blocks'])); ?>
        <label class="choice">
          <input type="radio" name="template" value="<?= (int) $tpl['id'] ?>">
          <span><strong><?= e($tpl['name']) ?></strong><small><?= e(implode(' · ', $types) ?: 'leer') ?></small></span>
        </label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <button class="btn btn--primary" type="submit"><?= e($label) ?> anlegen</button>
</form>
<?php admin_foot();
