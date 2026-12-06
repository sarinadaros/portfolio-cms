<?php
/** Footer: aus Blöcken aufgebaut, gilt für alle Seiten und Projekte (Block-Editor wie bei Seiten) */
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $blocks = footer_blocks_from_form((string) ($_POST['blocks'] ?? ''));
    if ($blocks === null) {
        // Schutz: ohne gültige Block-Liste nichts speichern
        flash('Nicht gespeichert: Der Editor hat die Blöcke nicht mitgeschickt. Bitte Seite neu laden und nochmals versuchen.', 'error');
        redirect(url('admin/footer.php'));
    }
    save_settings(['footer_blocks' => $blocks]);
    flash('Footer gespeichert.');
    redirect(url('admin/footer.php'));
}

$blocks = footer_blocks();
$jsData = [
    'blocks' => $blocks,
    'media' => media_map_for_js(blocks_media_ids($blocks)),
    'types' => footer_block_types(),
    'textStyles' => type_style_options(),
    // Formatierung «Farbe» im Text: Farben aus dem Corporate Design Manual
    'textColors' => text_colors_for_js(),
    // Footer hat nur wenige Blöcke: beim Öffnen alle aufgeklappt, damit man die Felder gleich sieht
    'openBlocks' => true,
];

// Vorschau: Startseite mit den ungespeicherten Änderungen in neuem Tab
$actions = '<button class="btn btn--ghost" type="submit" form="editor-form" formaction="' . e(url('admin/preview.php?part=footer')) . '" formtarget="_blank" data-preview>Vorschau</button>'
    . '<button class="btn btn--primary" type="submit" form="editor-form" data-save>Speichern</button>';
admin_head('Footer', 'footer', ['actions' => $actions]);
?>
<form id="editor-form" class="editor editor--single" method="post" data-editor-form>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" data-action>
  <input type="hidden" name="blocks" value="" data-blocks-input>

  <div class="editor__main">
    <?php // Titel mit ?-Hinweis, darunter ein sichtbarer Satz, wofür die Seite da ist ?>
    <section class="panel footer-intro">
      <div class="panel__head">
        <h2>Inhalt des Footers</h2>
        <p class="hint">Tipp: Block «Links» für Social Media, E-Mail und Impressum, Block «Copyright» für «© Jahr Name». Breite und Reihenfolge stellst du in jedem Block ein.</p>
      </div>
      <p class="footer-intro__text">Erscheint unten auf allen Seiten und Projekten.</p>
    </section>
    <div class="blocks-editor" data-blocks-editor></div>
  </div>
</form>
<script type="application/json" id="editor-data"><?= json_encode($jsData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php admin_foot(['picker.js', 'editor.js']);
