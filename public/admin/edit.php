<?php
/**
 * Editor für Seiten, Projekte und Vorlagen.
 *   edit.php?id=5        Seite oder Projekt
 *   edit.php?template=2  Vorlage
 */
require __DIR__ . '/_init.php';
require_login();

$isTemplate = isset($_GET['template']);
$id = (int) ($isTemplate ? $_GET['template'] : ($_GET['id'] ?? 0));

if ($isTemplate) {
    $tpl = q('SELECT * FROM templates WHERE id = ?', [$id])->fetch();
    if (!$tpl) {
        flash('Vorlage nicht gefunden.', 'error');
        redirect(url('admin/templates.php'));
    }
    $entry = [
        'id' => (int) $tpl['id'], 'type' => $tpl['type'], 'layout' => $tpl['layout'],
        'blocks' => json_decode_array($tpl['blocks']), 'title' => ['de' => $tpl['name'], 'en' => ''],
    ];
} else {
    $entry = entry_get($id);
    if (!$entry) {
        flash('Eintrag nicht gefunden.', 'error');
        redirect(url('admin/'));
    }
    if ($entry['deleted_at']) {
        flash('«' . tr($entry['title'], 'de') . '» liegt im Papierkorb. Zum Bearbeiten zuerst wiederherstellen.', 'warn');
        redirect(url('admin/trash.php'));
    }
}
$type = $entry['type'];
$isHome = !$isTemplate && $type === 'page' && $entry['slug'] === 'home';
$self = $isTemplate ? 'admin/edit.php?template=' . $id : 'admin/edit.php?id=' . $id;

/* ---------- Speichern und Aktionen ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? 'save');
    $blocks = blocks_from_form($_POST['blocks'] ?? null);
    if ($blocks === null && $action !== 'delete') {
        // Schutz: ohne gültige Block-Liste nichts speichern, damit keine Blöcke verloren gehen
        flash('Nicht gespeichert: Der Editor hat die Blöcke nicht mitgeschickt. Bitte Seite neu laden und nochmals versuchen.', 'error');
        redirect(url($self));
    }
    $layout = pick($_POST['layout'] ?? '', ['standard', 'hero', 'minimal'], 'standard');

    if ($isTemplate) {
        if ($action === 'delete') {
            q('DELETE FROM templates WHERE id = ?', [$id]);
            flash('Vorlage gelöscht.');
            redirect(url('admin/templates.php'));
        }
        $name = trim((string) ($_POST['title']['de'] ?? '')) ?: 'Vorlage';
        q('UPDATE templates SET name = ?, layout = ?, blocks = ? WHERE id = ?', [$name, $layout, to_json($blocks), $id]);
        flash('Vorlage gespeichert.');
        redirect(url($self));
    }

    if ($action === 'delete') {
        if ($isHome) {
            flash('Die Startseite kann nicht gelöscht werden.', 'error');
            redirect(url($self));
        }
        q('UPDATE entries SET deleted_at = ? WHERE id = ?', [now(), $id]);
        flash('«' . tr($entry['title'], 'de') . '» liegt jetzt im Papierkorb.');
        redirect(url('admin/'));
    }

    if ($action === 'duplicate') {
        $title = clean_tr($_POST['title'] ?? []);
        $title['de'] = trim($title['de'] . ' (Kopie)');
        $pos = (int) q('SELECT COALESCE(MAX(position), 0) + 1 FROM entries WHERE type = ?', [$type])->fetchColumn();
        $copy = array_map(function ($b) {
            $b['id'] = bin2hex(random_bytes(4));
            return $b;
        }, $blocks);
        q('INSERT INTO entries (type, slug, title, intro, seo, meta, blocks, layout, cover_id, status, show_title, position, created_at, updated_at)
           SELECT type, ?, ?, intro, seo, meta, ?, ?, cover_id, \'draft\', show_title, ?, ?, ? FROM entries WHERE id = ?', [
            unique_slug($type, $entry['slug'] . '-kopie'), to_json($title), to_json($copy), $layout, $pos, now(), now(), $id,
        ]);
        $newId = (int) db()->lastInsertId();
        q('INSERT INTO entry_categories (entry_id, category_id) SELECT ?, category_id FROM entry_categories WHERE entry_id = ?', [$newId, $id]);
        flash('Kopie angelegt (als Entwurf).');
        redirect(url('admin/edit.php?id=' . $newId));
    }

    if ($action === 'save_template') {
        $name = trim((string) ($_POST['template_name'] ?? ''));
        if ($name === '') {
            $name = ($type === 'project' ? 'Projekt: ' : 'Seite: ') . tr($entry['title'], 'de');
        }
        q('INSERT INTO templates (name, type, layout, blocks, created_at) VALUES (?, ?, ?, ?, ?)', [$name, $type, $layout, to_json($blocks), now()]);
        flash('Vorlage «' . $name . '» gespeichert. Ungespeicherte Änderungen am Inhalt sind darin enthalten, aber hier noch nicht gespeichert.');
        // weiter unten normal speichern, damit nichts verloren geht
    }

    // Normales Speichern
    $title = clean_tr($_POST['title'] ?? []);
    if ($title['de'] === '') {
        $title['de'] = tr($entry['title'], 'de') ?: 'Ohne Titel';
    }
    $slugInput = trim((string) ($_POST['slug'] ?? ''));
    // Neues Projekt aus der Sidebar heisst zuerst «Neues Projekt»: Solange die Adresse noch
    // «neues-projekt» ist und nicht selbst geändert wurde, folgt sie dem richtigen Titel.
    if (preg_match('/^neues-projekt(-\d+)?$/', $entry['slug']) && $slugInput === $entry['slug']) {
        $slugInput = '';
    }
    $slug = $isHome ? 'home' : unique_slug($type, $slugInput !== '' ? $slugInput : $title['de'], $id);
    $status = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
    $meta = normalize_meta((array) ($_POST['meta'] ?? []));
    $seo = normalize_seo((array) ($_POST['seo'] ?? []));
    $publishedAt = $status === 'published' ? ($entry['published_at'] ?: now()) : $entry['published_at'];

    q('UPDATE entries SET slug = ?, title = ?, seo = ?, meta = ?, blocks = ?, layout = ?, cover_id = ?, status = ?,
        show_title = ?, updated_at = ?, published_at = ? WHERE id = ?', [
        $slug, to_json($title), to_json($seo), to_json($meta), to_json($blocks), $layout,
        ((int) ($_POST['cover_id'] ?? 0)) ?: null, $status,
        !empty($_POST['show_title']) ? 1 : 0,
        now(), $publishedAt, $id,
    ]);

    if ($type === 'project') {
        q('DELETE FROM entry_categories WHERE entry_id = ?', [$id]);
        $valid = array_keys(categories_all());
        foreach ((array) ($_POST['categories'] ?? []) as $cid) {
            if (in_array((int) $cid, $valid, true)) {
                q('INSERT OR IGNORE INTO entry_categories (entry_id, category_id) VALUES (?, ?)', [$id, (int) $cid]);
            }
        }
    }

    if ($action !== 'save_template') {
        $was = $entry['status'];
        flash($status === 'published' && $was !== 'published' ? 'Gespeichert und veröffentlicht.' : 'Gespeichert.');
    }
    if ($slugInput !== '' && slugify($slugInput) !== $slug && !$isHome) {
        flash('Die Adresse «' . slugify($slugInput) . '» war schon vergeben. Neu: «' . $slug . '».', 'warn');
    }
    redirect(url($self));
}

/* ---------- Formular ---------- */

$label = $isTemplate ? 'Vorlage' : ($type === 'page' ? 'Seite' : 'Projekt');
$selectedCats = $isTemplate ? [] : (entry_category_map()[$id] ?? []);
$mediaIds = blocks_media_ids($entry['blocks']);
if (!empty($entry['seo']['image_id'])) {
    $mediaIds[] = (int) $entry['seo']['image_id'];
}
if (!empty($entry['cover_id'])) {
    $mediaIds[] = $entry['cover_id'];
}
if (!empty($entry['meta']['thumb_id'])) {
    $mediaIds[] = (int) $entry['meta']['thumb_id'];
}
$jsData = [
    'blocks' => $entry['blocks'],
    'media' => media_map_for_js($mediaIds),
    'categories' => array_values(array_map(fn ($c) => ['id' => $c['id'], 'name' => tr($c['name'], 'de')], categories_all())),
    // Für den Block «Testimonial»: Auswahlliste der Projekte
    'projects' => array_map(fn ($p) => [
        'id' => $p['id'],
        'name' => entry_title($p) . ($p['status'] === 'published' ? '' : ' (Entwurf)'),
    ], entries('project', false)),
    'type' => $type,
    // Für den Text-Block: Auswahl des Textstils aus dem Corporate Design Manual
    'textStyles' => type_style_options(),
    // Formatierung «Farbe» im Text: Farben aus dem Corporate Design Manual
    'textColors' => text_colors_for_js(),
];
$en = en_enabled();
$val = fn (array $arr, string $l) => e($arr[$l] ?? '');

$actions = '';
if (!$isTemplate) {
    // Vorschau zeigt auch ungespeicherte Änderungen (admin/preview.php), ohne zu speichern
    $actions .= '<button class="btn btn--ghost" type="submit" form="editor-form" formaction="' . e(url('admin/preview.php?id=' . $id)) . '" formtarget="_blank" data-preview>Vorschau ↗</button>';
}
$actions .= '<button class="btn btn--primary" type="submit" form="editor-form" data-save>Speichern</button>';

admin_head(($isTemplate ? 'Vorlage: ' : '') . (tr($entry['title'], 'de') ?: '(ohne Titel)'), $isTemplate ? 'templates' : 'edit', ['actions' => $actions]);
?>
<form id="editor-form" class="editor" method="post" data-editor-form>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" data-action>
  <input type="hidden" name="blocks" value="" data-blocks-input>
  <input type="hidden" name="preview_lang" value="de" data-preview-lang>

  <div class="editor__main">
    <?php if ($en): ?>
      <div class="lang-tabs" role="tablist" aria-label="Sprache bearbeiten">
        <button type="button" class="is-active" data-edit-lang="de">Deutsch</button>
        <button type="button" data-edit-lang="en">English</button>
        <span class="hint">Leere englische Felder zeigen auf der Website den deutschen Text.</span>
      </div>
    <?php endif; ?>

    <?php if (!$isTemplate): ?>
      <?php // Header: hier nur zur Ansicht, bearbeitet wird er unter «Header» (gilt für alle Seiten) ?>
      <?php $logoMedia = media_get((int) setting('logo_id'), 'image'); ?>
      <div class="block-card block-card--locked" aria-label="Header (nur Ansicht)">
        <div class="block-card__head">
          <span class="block-card__type">Header</span>
          <span class="block-card__tag">nur Ansicht</span>
          <span class="block-card__summary">
            <?= e($logoMedia ? 'Logo' : setting('site_title')) ?> · Menü: <?= e(implode(' · ', array_column(menu_links(), 'label')) ?: 'leer') ?>
          </span>
          <a class="btn btn--small btn--ghost" href="<?= e(url('admin/menu.php')) ?>">Bearbeiten</a>
        </div>
      </div>
    <?php endif; ?>
    <?php // Titel: im gleichen Kasten wie die Blöcke, aber fest an dieser Stelle (ergibt Adresse, Menü-Text und Browser-Titel) ?>
    <?php // Zuklappbar wie die Blöcke: Klick auf die Kopfzeile oder auf den Pfeil (editor.js) ?>
    <div class="block-card block-card--title" data-title-card>
      <div class="block-card__head">
        <?php if ($isTemplate): ?>
          <span class="block-card__type">Name der Vorlage</span>
        <?php else: ?>
          <?php // H1 = Hauptüberschrift. Ohne sichtbaren Titel wird die erste Überschrift zur H1. ?>
          <span class="block-card__type">Titel</span>
          <span class="block-card__tag" data-title-level data-shown="H1" data-hidden="nicht sichtbar"><?= $type === 'project' || $entry['show_title'] ? 'H1' : 'nicht sichtbar' ?></span>
        <?php endif; ?>
        <span class="block-card__summary" data-title-summary></span>
        <button type="button" class="icon-btn chev" data-title-collapse aria-expanded="true" aria-label="Titel ein- oder ausklappen" title="Ein-/Ausklappen"></button>
      </div>
      <div class="block-card__body">
        <?php if (!$isTemplate): ?>
          <?php // Textstil des Titels als Formatierung direkt über dem Feld (wie beim Text-Block) ?>
          <div class="rte__bar format-bar format-bar--box">
            <label class="format-style"><span>Stil</span>
              <select class="format-select" name="meta[title_style]" aria-label="Textstil Titel" title="Textstil Titel">
                <?php foreach (type_style_options() as [$styleKey, $styleName]): ?>
                  <option value="<?= e($styleKey) ?>" <?= ($entry['meta']['title_style'] ?? 'h1') === $styleKey ? 'selected' : '' ?>><?= e($styleName) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
        <?php endif; ?>
        <input class="title-input lang-de" type="text" name="title[de]" value="<?= $val($entry['title'], 'de') ?>" placeholder="<?= $isTemplate ? 'Name der Vorlage' : 'Titel' ?>" aria-label="Titel" required>
        <?php if (!$isTemplate): ?>
          <input class="title-input lang-en" type="text" name="title[en]" value="<?= $val($entry['title'], 'en') ?>" placeholder="Title (English)" aria-label="Titel Englisch">
          <?php // Titel auf der Website zeigen oder ausblenden (Projekte zeigen ihn immer) ?>
          <?php if ($type === 'page'): ?>
            <label class="check"><input type="checkbox" name="show_title" value="1" <?= $entry['show_title'] ? 'checked' : '' ?>> Titel auf der Seite anzeigen</label>
          <?php else: ?>
            <input type="hidden" name="show_title" value="1">
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <?php // Projektinfos: fester Kasten wie der Titel (immer da, nicht löschbar), auf der Website das Band unter dem Titel ?>
    <?php if (!$isTemplate && $type === 'project'): ?>
      <div class="block-card block-card--title is-collapsed" data-fixed-card>
        <div class="block-card__head">
          <span class="block-card__type">Projektinfos</span>
          <span class="block-card__summary" data-fixed-summary></span>
          <button type="button" class="icon-btn chev" data-fixed-collapse aria-expanded="false" aria-label="Projektinfos ein- oder ausklappen" title="Ein-/Ausklappen"></button>
        </div>
        <div class="block-card__body">
          <?php
          // Bisherige Einträge aller Projekte als Vorschläge (<datalist>): erscheinen als Dropdown, Neues tippen geht weiter
          $suggest = ['meta-years' => [], 'meta-clients' => [], 'meta-clients-en' => []];
          foreach (entries('project', false) as $p) {
              $suggest['meta-years'][] = trim((string) ($p['meta']['year'] ?? ''));
              $suggest['meta-clients'][] = trim((string) ($p['meta']['client']['de'] ?? ''));
              $suggest['meta-clients-en'][] = trim((string) ($p['meta']['client']['en'] ?? ''));
          }
          ?>
          <?php foreach ($suggest as $listId => $values): ?>
            <datalist id="<?= $listId ?>">
              <?php foreach (array_unique(array_filter($values, 'strlen')) as $v): ?><option value="<?= e($v) ?>"></option><?php endforeach; ?>
            </datalist>
          <?php endforeach; ?>
          <?php // Textstil der Projektinfos als Formatierung zuoberst im Kasten ?>
          <div class="rte__bar format-bar format-bar--box">
            <label class="format-style"><span>Stil</span>
              <select class="format-select" name="meta[info_style]" aria-label="Textstil Projektinfos" title="Textstil Projektinfos">
                <?php foreach (type_style_options() as [$styleKey, $styleName]): ?>
                  <option value="<?= e($styleKey) ?>" <?= ($entry['meta']['info_style'] ?? 'caption') === $styleKey ? 'selected' : '' ?>><?= e($styleName) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <?php // Ausgeschaltet: Felder bleiben gespeichert, das Band erscheint nur nicht auf der Website ?>
          <input type="hidden" name="meta[show_info]" value="0">
          <label class="check"><input type="checkbox" name="meta[show_info]" value="1" data-show-info <?= ($entry['meta']['show_info'] ?? true) ? 'checked' : '' ?>> Projektinfos auf der Website anzeigen</label>
          <label class="field">
            <span class="field__label">Jahr</span>
            <input type="text" name="meta[year]" value="<?= e($entry['meta']['year'] ?? '') ?>" placeholder="2025" list="meta-years" autocomplete="off">
          </label>
          <label class="field lang-de">
            <span class="field__label">Kunde / Kontext</span>
            <input type="text" name="meta[client][de]" value="<?= $val($entry['meta']['client'] ?? [], 'de') ?>" placeholder="z. B. FHGR, Valida" list="meta-clients" autocomplete="off">
          </label>
          <label class="field lang-en">
            <span class="field__label">Client (EN)</span>
            <input type="text" name="meta[client][en]" value="<?= $val($entry['meta']['client'] ?? [], 'en') ?>" list="meta-clients-en" autocomplete="off">
          </label>
          <div class="field" data-cat-select>
            <span class="field__label">Kategorie</span>
            <?php if (categories_all()): ?>
              <?php // Dropdown mit Kästchen; die gewählten stehen darunter mit × zum Entfernen (Skript in editor.js) ?>
              <details class="cat-select">
                <summary class="cat-select__toggle">Kategorie wählen</summary>
                <div class="cat-select__list">
                  <?php foreach (categories_all() as $cat): ?>
                    <label class="check">
                      <input type="checkbox" name="categories[]" value="<?= $cat['id'] ?>" data-cat-name="<?= e(tr($cat['name'], 'de')) ?>" <?= in_array($cat['id'], $selectedCats, true) ? 'checked' : '' ?>>
                      <?= e(tr($cat['name'], 'de')) ?>
                    </label>
                  <?php endforeach; ?>
                </div>
              </details>
              <div class="cat-chips" data-cat-chips></div>
            <?php else: ?>
              <p class="hint hint--keep">Noch keine Kategorien.</p>
            <?php endif; ?>
            <p class="hint hint--keep"><a href="<?= e(url('admin/categories.php')) ?>">Kategorien verwalten</a></p>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="blocks-editor" data-blocks-editor></div>
    <?php if (!$isTemplate): ?>
      <?php // Footer: hier nur zur Ansicht, bearbeitet wird er unter «Footer» (gilt für alle Seiten) ?>
      <div class="block-card block-card--locked block-card--locked-end" aria-label="Footer (nur Ansicht)">
        <div class="block-card__head">
          <span class="block-card__type">Footer</span>
          <span class="block-card__tag">nur Ansicht</span>
          <span class="block-card__summary">
            <?= e(implode(' · ', array_map(fn ($b) => block_label($b['type']), footer_blocks())) ?: 'leer') ?>
          </span>
          <a class="btn btn--small btn--ghost" href="<?= e(url('admin/footer.php')) ?>">Bearbeiten</a>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <aside class="editor__side">
    <?php // linker Rand: Breite der Spalte rechts ziehen (admin.js) ?>
    <div class="resize-handle resize-handle--right" data-resize="editor_side" data-resize-var="--editor-side" data-resize-side="right" data-resize-min="240" data-resize-max="560" data-resize-default="300" title="Ziehen, um die Breite zu ändern (Doppelklick: Standard)" aria-hidden="true"></div>
    <?php if (!$isTemplate): ?>
      <details class="side-box" open>
        <summary><h2>Status</h2></summary>
        <div class="segmented">
          <label><input type="radio" name="status" value="draft" <?= $entry['status'] === 'draft' ? 'checked' : '' ?>><span>Entwurf</span></label>
          <label><input type="radio" name="status" value="published" <?= $entry['status'] === 'published' ? 'checked' : '' ?>><span>Online</span></label>
        </div>
        <p class="hint">Entwürfe siehst nur du (eingeloggt).</p>
        <p class="hint hint--keep">Zuletzt gespeichert: <?= e(date('d.m.Y, H:i', strtotime($entry['updated_at']))) ?></p>
      </details>

      <details class="side-box">
        <summary><h2>Adresse</h2></summary>
        <?php if ($isHome): ?>
          <p class="hint hint--keep">Startseite: <code>/</code></p>
        <?php else: ?>
          <label class="slug-field">
            <span><?= e($type === 'project' ? '/projekt/' : '/') ?></span>
            <input type="text" name="slug" value="<?= e($entry['slug']) ?>" pattern="[a-z0-9\-]+" title="Nur Kleinbuchstaben, Zahlen und Bindestriche">
          </label>
          <p class="hint">Nach dem Veröffentlichen möglichst nicht mehr ändern.</p>
        <?php endif; ?>
      </details>
    <?php endif; ?>

    <details class="side-box">
      <summary><h2>Layout</h2></summary>
      <?php
      // Seiten: nur ohne oder mit grossem Titelbild («Standard» sah bei Seiten gleich aus wie «Ohne Titelbild»)
      $layouts = $type === 'page'
          ? ['minimal' => 'Ohne Titelbild', 'hero' => 'Grosses Titelbild oben']
          : ['standard' => 'Standard (Titel, dann Titelbild)', 'hero' => 'Grosses Titelbild oben', 'minimal' => 'Ohne Titelbild'];
      $currentLayout = $type === 'page' && $entry['layout'] === 'standard' ? 'minimal' : $entry['layout'];
      ?>
      <select name="layout">
        <?php foreach ($layouts as $k => $l): ?>
          <option value="<?= $k ?>" <?= $currentLayout === $k ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!$isTemplate): ?>
        <div class="cover-field" data-image-field>
          <span class="field__label">Titelbild</span>
          <input type="hidden" name="cover_id" value="<?= (int) $entry['cover_id'] ?>" data-image-input>
          <?php // Bildmittelpunkt: Klick ins Vorschaubild (editor.js); bestimmt, wo das Bild beim Zuschneiden bleibt ?>
          <input type="hidden" name="meta[cover_focus]" value="<?= e($entry['meta']['cover_focus'] ?? '50% 50%') ?>" data-focus-input>
          <div class="cover-preview" data-image-preview></div>
          <div class="row">
            <button type="button" class="btn btn--small" data-image-pick>Bild wählen</button>
            <button type="button" class="btn btn--small btn--ghost" data-image-clear>Entfernen</button>
          </div>
          <p class="hint">Erscheint oben auf der Seite (je nach Layout) und beim Teilen. Klick ins Bild, um den Mittelpunkt zu setzen: Diese Stelle bleibt beim Zuschneiden («Grosses Titelbild oben») immer sichtbar.</p>
        </div>
        <?php if ($type === 'project'): ?>
          <?php // Eigenes Vorschaubild für die Projektliste; leer = Titelbild ?>
          <div class="cover-field" data-image-field>
            <span class="field__label">Vorschaubild (Projektliste)</span>
            <input type="hidden" name="meta[thumb_id]" value="<?= (int) ($entry['meta']['thumb_id'] ?? 0) ?>" data-image-input>
            <input type="hidden" name="meta[thumb_focus]" value="<?= e($entry['meta']['thumb_focus'] ?? '50% 50%') ?>" data-focus-input>
            <div class="cover-preview" data-image-preview></div>
            <div class="row">
              <button type="button" class="btn btn--small" data-image-pick>Bild wählen</button>
              <button type="button" class="btn btn--small btn--ghost" data-image-clear>Entfernen</button>
            </div>
            <p class="hint">Erscheint in der Projektliste, im Karussell und im Spaltenwechsel. Leer = Titelbild. So kannst du Banner und Vorschau getrennt wählen. Klick ins Bild setzt den Mittelpunkt.</p>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </details>

    <?php if (!$isTemplate && $type === 'page'): ?>
      <details class="side-box">
        <summary><h2>Navigation</h2></summary>
        <p class="hint">Das Menü stellst du unter <a href="<?= e(url('admin/menu.php')) ?>">Header</a> zusammen.</p>
        <p class="hint">Links im Footer (z. B. Impressum) setzt du unter <a href="<?= e(url('admin/footer.php')) ?>">Footer</a>.</p>
      </details>
    <?php endif; ?>

    <?php if (!$isTemplate): ?>
      <details class="side-box">
        <summary><h2>Suchmaschinen &amp; Teilen</h2></summary>
        <?php // Google-Vorschau: zeigt Titel und Beschreibung so, wie Google sie etwa anzeigt (seo.js) ?>
        <div class="serp" data-serp data-default-title="<?= e(entry_page_title(['seo' => []] + $entry)) ?>" data-default-desc="<?= e(entry_description(['seo' => []] + $entry)) ?>">
          <span class="serp__url"><?= e(preg_replace('~^https?://~', '', full_url(entry_url($entry)))) ?></span>
          <span class="serp__title" data-serp-title></span>
          <span class="serp__desc" data-serp-desc></span>
        </div>
        <label class="field lang-de">
          <span class="field__label">Titel bei Google <output class="counter" data-count-for="seo-title" data-max="60"></output></span>
          <input type="text" name="seo[title][de]" value="<?= $val($entry['seo']['title'] ?? [], 'de') ?>" placeholder="leer = automatisch" data-seo-title id="seo-title">
        </label>
        <label class="field lang-en">
          <span class="field__label">Browser title (EN)</span>
          <input type="text" name="seo[title][en]" value="<?= $val($entry['seo']['title'] ?? [], 'en') ?>">
        </label>
        <label class="field lang-de">
          <span class="field__label">Beschreibung bei Google <output class="counter" data-count-for="seo-desc" data-max="155"></output></span>
          <textarea name="seo[description][de]" rows="3" maxlength="300" placeholder="leer = Einleitung" data-seo-desc id="seo-desc"><?= $val($entry['seo']['description'] ?? [], 'de') ?></textarea>
        </label>
        <label class="field lang-en">
          <span class="field__label">Description (EN)</span>
          <textarea name="seo[description][en]" rows="3" maxlength="300"><?= $val($entry['seo']['description'] ?? [], 'en') ?></textarea>
        </label>
        <p class="hint">Ideal: Titel bis etwa 60 Zeichen, Beschreibung bis etwa 155. Längeres schneidet Google ab.</p>

        <div class="cover-field" data-image-field>
          <span class="field__label">Bild beim Teilen</span>
          <input type="hidden" name="seo[image_id]" value="<?= (int) ($entry['seo']['image_id'] ?? 0) ?>" data-image-input>
          <div class="cover-preview" data-image-preview></div>
          <div class="row">
            <button type="button" class="btn btn--small" data-image-pick>Bild wählen</button>
            <button type="button" class="btn btn--small btn--ghost" data-image-clear>Entfernen</button>
          </div>
          <p class="hint">Erscheint, wenn jemand den Link teilt (WhatsApp, LinkedIn …). Ideal 1200 × 630 px. Leer = Titelbild.</p>
        </div>

        <label class="check"><input type="checkbox" name="seo[noindex]" value="1" <?= !empty($entry['seo']['noindex']) ? 'checked' : '' ?>> Nicht bei Google anzeigen</label>
        <p class="hint">Sinnvoll z. B. für Impressum und Datenschutz. Die Seite bleibt erreichbar, erscheint aber nicht in Suchergebnissen und nicht in der Sitemap.</p>
      </details>
    <?php endif; ?>

    <?php // Seltene Aktionen: als Vorlage speichern, duplizieren, in den Papierkorb ?>
    <details class="side-box side-box--actions">
      <summary><h2>Aktionen</h2></summary>
      <?php if (!$isTemplate): ?>
        <details class="inline-details">
          <summary class="linkbtn">Als Vorlage speichern …</summary>
          <label class="field">
            <span class="field__label">Name der Vorlage</span>
            <input type="text" name="template_name" placeholder="z. B. Projekt: Kampagne">
          </label>
          <button type="submit" class="btn btn--small" data-submit-action="save_template">Vorlage speichern</button>
        </details>
        <button type="submit" class="linkbtn" data-submit-action="duplicate">Duplizieren</button>
      <?php endif; ?>
      <?php if (!$isHome): ?>
        <button type="submit" class="linkbtn linkbtn--danger" data-submit-action="delete" data-confirm="<?= e($label) ?> in den Papierkorb verschieben? Auf der Website ist der Eintrag dann nicht mehr sichtbar.">In den Papierkorb</button>
      <?php endif; ?>
    </details>
  </aside>
</form>

<script type="application/json" id="editor-data"><?= json_encode($jsData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php admin_foot(['picker.js', 'editor.js', 'seo.js']);
