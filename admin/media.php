<?php
/** Mediathek: Bilder, Videos, Schriften hochladen und ordnen */
require __DIR__ . '/_init.php';
require_login();

admin_head('Mediathek', 'media');
?>
<div class="library" data-library>
  <aside>
    <div class="folders" data-folders></div>
    <div class="folders__new">
      <button type="button" class="btn btn--small btn--ghost" data-folder-new>+ Ordner</button>
      <form data-folder-form hidden class="inline-form">
        <input type="text" name="name" placeholder="Name des Ordners" maxlength="60" required>
        <button class="btn btn--small" type="submit">Anlegen</button>
      </form>
    </div>
  </aside>

  <section>
    <div class="lib-toolbar">
      <input type="search" placeholder="Suchen …" aria-label="Suchen" data-search>
      <select aria-label="Dateiart" data-kind>
        <option value="all">Alle Arten</option>
        <option value="image">Bilder</option>
        <option value="video">Videos</option>
        <option value="font">Schriften</option>
        <option value="file">PDF</option>
      </select>
      <span class="spacer"></span>
      <span data-folder-tools hidden class="row">
        <button type="button" class="btn btn--small btn--ghost" data-folder-rename>Ordner umbenennen</button>
        <button type="button" class="btn btn--small btn--ghost btn--danger" data-folder-delete>Ordner löschen</button>
      </span>
      <button type="button" class="btn btn--primary btn--small" data-upload>↑ Hochladen</button>
      <input type="file" multiple hidden data-file accept="image/*,video/*,.pdf,.woff2,.woff">
    </div>

    <div class="dropzone" data-dropzone>Dateien hierher ziehen oder «Hochladen» klicken · Bilder (JPG, PNG, WebP, GIF), Videos (MP4, WebM, MOV), Schriften (WOFF2), PDF</div>
    <div class="uploads-progress" data-progress></div>
    <div class="grid" data-grid></div>
    <p class="hint">Oranger Punkt = Alt-Text fehlt. Bilder auf einen Ordner links ziehen, um sie zu verschieben.</p>
  </section>
</div>
<?php admin_foot(['picker.js', 'media.js']);
