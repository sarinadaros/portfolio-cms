<?php
/** Header & Menü: Menüpunkte der Kopfzeile (Seiten, Projekte, externe Links) und Einstellungen der Kopfzeile */
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Reihenfolge = Reihenfolge im Formular. Ziel kommt als «entry:5» oder «url».
    $items = [];
    foreach ((array) ($_POST['menu'] ?? []) as $in) {
        $in = (array) $in;
        $target = (string) ($in['target'] ?? '');
        if ($target === 'url') {
            $in['target'] = 'url';
        } elseif (preg_match('/^entry:(\d+)$/', $target, $m)) {
            $in['target'] = 'entry';
            $in['entry_id'] = (int) $m[1];
        } else {
            continue;
        }
        $item = normalize_menu_item($in);
        if ($item) {
            $items[] = $item;
        }
        if (count($items) >= 20) {
            break;
        }
    }

    save_settings([
        'menu_items' => $items,
        'header_sticky' => !empty($_POST['header_sticky']),
    ]);
    flash('Header & Menü gespeichert.');
    redirect(url('admin/menu.php'));
}

$pages = entries('page', false);
$projects = entries('project', false);
$draft = fn (array $e) => $e['status'] === 'published' ? '' : ' (Entwurf)';

/** Eine Zeile für einen Menüpunkt. $i = Platz im Formular (bei neuen Zeilen «__i__») */
$row = function (string $i, array $item) use ($pages, $projects, $draft) {
    $target = $item['target'] === 'url' ? 'url' : 'entry:' . $item['entry_id'];
    $isUrl = $item['target'] === 'url';
    $n = 'menu[' . $i . ']';
    ob_start(); ?>
    <li class="menu-item" data-menu-item>
      <div class="menu-item__fields">
        <label class="field">
          <span class="field__label">Ziel</span>
          <select name="<?= $n ?>[target]" data-menu-target>
            <optgroup label="Seiten">
              <?php foreach ($pages as $p): ?>
                <option value="entry:<?= $p['id'] ?>" <?= $target === 'entry:' . $p['id'] ? 'selected' : '' ?>><?= e(entry_title($p) . $draft($p)) ?></option>
              <?php endforeach; ?>
            </optgroup>
            <optgroup label="Projekte">
              <?php foreach ($projects as $p): ?>
                <option value="entry:<?= $p['id'] ?>" <?= $target === 'entry:' . $p['id'] ? 'selected' : '' ?>><?= e(entry_title($p) . $draft($p)) ?></option>
              <?php endforeach; ?>
            </optgroup>
            <option value="url" <?= $isUrl ? 'selected' : '' ?>>Externer Link …</option>
          </select>
        </label>
        <label class="field">
          <span class="field__label">Text im Menü</span>
          <input type="text" name="<?= $n ?>[label]" value="<?= e($item['label']['de'] ?? '') ?>" maxlength="60" placeholder="leer = Titel der Seite">
        </label>
        <label class="field" data-menu-url <?= $isUrl ? '' : 'hidden' ?>>
          <span class="field__label">Adresse</span>
          <input type="text" name="<?= $n ?>[url]" value="<?= e($item['url']) ?>" placeholder="https://…">
        </label>
        <label class="check" data-menu-url <?= $isUrl ? '' : 'hidden' ?>>
          <input type="checkbox" name="<?= $n ?>[new_tab]" value="1" <?= $item['new_tab'] ? 'checked' : '' ?>> In neuem Tab öffnen
        </label>
      </div>
      <div class="menu-item__actions">
        <button type="button" class="btn btn--small btn--ghost" data-menu-up aria-label="Nach oben">↑</button>
        <button type="button" class="btn btn--small btn--ghost" data-menu-down aria-label="Nach unten">↓</button>
        <button type="button" class="btn btn--small btn--ghost btn--danger" data-menu-remove aria-label="Entfernen">✕</button>
      </div>
    </li>
    <?php return ob_get_clean();
};

$emptyItem = ['target' => 'entry', 'entry_id' => $pages[0]['id'] ?? 0, 'url' => '', 'label' => [], 'new_tab' => false];

$actions = '<button class="btn btn--primary" type="submit" form="menu-form" data-save>Speichern</button>';
admin_head('Header & Menü', 'menu', ['actions' => $actions]);
?>
<form method="post" id="menu-form" class="settings" data-menu-form>
  <?= csrf_field() ?>

  <section class="panel">
    <div class="panel__head">
      <h2>Menü</h2>
      <p class="hint">Gilt für alle Seiten und Projekte. Entwürfe erscheinen erst im Menü, wenn sie online sind. Die Startseite erreicht man über das Logo.</p>
    </div>
    <ul class="menu-list" data-menu-list>
      <?php foreach (menu_items() as $index => $item) echo $row('m' . $index, $item); ?>
    </ul>
    <p class="empty" data-menu-empty <?= menu_items() ? 'hidden' : '' ?>>Noch keine Menüpunkte.</p>
    <button type="button" class="btn btn--small" data-menu-add>+ Menüpunkt</button>
    <template data-menu-template><?= $row('__i__', $emptyItem) ?></template>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Kopfzeile</h2></div>
    <label class="check"><input type="checkbox" name="header_sticky" value="1" <?= setting('header_sticky') ? 'checked' : '' ?>> Kopfzeile bleibt oben (verschwindet beim Runterscrollen, erscheint beim Hochscrollen)</label>
    <p class="hint">Das Logo stellst du unter <a href="<?= e(url('admin/brand.php')) ?>">Brand Guidelines</a> ein. Auf dem Handy wird das Menü automatisch zum Burger-Menü.</p>
  </section>

  <div class="sticky-save">
    <button class="btn btn--primary" type="submit">Header &amp; Menü speichern</button>
  </div>
</form>
<?php admin_foot(['menu.js']);
