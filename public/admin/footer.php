<?php
/** Footer: aus Blöcken aufgebaut, gilt für alle Seiten und Projekte (Block-Editor wie bei Seiten) */
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    // Nur Blöcke, die im Footer erlaubt sind
    $blocks = normalize_blocks(json_decode((string) ($_POST['blocks'] ?? '[]'), true));
    $blocks = array_values(array_filter($blocks, fn ($b) => in_array($b['type'], footer_block_types(), true)));
    save_settings(['footer_blocks' => $blocks]);
    flash('Footer gespeichert.');
    redirect(url('admin/footer.php'));
}

$blocks = footer_blocks();
$jsData = [
    'blocks' => $blocks,
    'media' => media_map_for_js(blocks_media_ids($blocks)),
    'types' => footer_block_types(),
];

$actions = '<button class="btn btn--primary" type="submit" form="editor-form" data-save>Speichern</button>';
admin_head('Footer', 'footer', ['actions' => $actions]);
?>
<form id="editor-form" class="editor editor--single" method="post" data-editor-form>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save" data-action>
  <input type="hidden" name="blocks" value="" data-blocks-input>

  <div class="editor__main">
    <p class="hint">Der Footer erscheint unten auf allen Seiten und Projekten. Tipp: Block «Links» für Social Media, E-Mail und Impressum, Block «Copyright» für «© Jahr Name».</p>
    <div class="blocks-editor" data-blocks-editor></div>
  </div>
</form>
<script type="application/json" id="editor-data"><?= json_encode($jsData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php admin_foot(['picker.js', 'editor.js']);
