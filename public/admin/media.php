<?php
/** Mediathek: Bilder, Videos, Schriften hochladen und ordnen */
require __DIR__ . '/_init.php';
require_login();

admin_head('Mediathek', 'media');
?>
<div class="library" data-library>
  <?php // Oben über beiden Spalten: Ordnerliste-Knopf und Pfad, Werkzeuge mit «Hochladen», Auswahl, Ablagefläche ?>
  <div class="library__top">
    <div class="library__head">
      <?php // Ordnerliste zuklappen (Zustand merkt sich media.js) ?>
      <button type="button" class="library__toggle" aria-expanded="true" aria-controls="library-folders" data-library-toggle title="Ordnerliste zu- oder aufklappen">
        <svg viewBox="0 0 8 12" aria-hidden="true"><path d="M6.5 1L1.5 6l5 5" fill="none" stroke="currentColor" stroke-width="1.4"/></svg><span>Ordner</span>
      </button>
      <nav class="crumbs" aria-label="Pfad" data-crumbs></nav>
    </div>
    <div class="lib-toolbar">
      <input type="search" placeholder="Suchen …" aria-label="Suchen" data-search>
      <select aria-label="Dateiart" data-kind>
        <option value="all">Alle Arten</option>
        <option value="image">Bilder</option>
        <option value="video">Videos</option>
        <option value="font">Schriften</option>
        <option value="file">PDF</option>
      </select>
      <select aria-label="Sortierung" data-sort>
        <option value="new">Neueste zuerst</option>
        <option value="old">Älteste zuerst</option>
        <option value="name">Name A–Z</option>
      </select>
      <span class="spacer"></span>
      <span data-folder-tools hidden class="row">
        <button type="button" class="btn btn--small btn--ghost" data-folder-rename>Ordner umbenennen</button>
        <button type="button" class="btn btn--small btn--ghost btn--danger" data-folder-delete>Ordner löschen</button>
      </span>
      <span class="view-switch" role="group" aria-label="Ansicht">
        <button type="button" class="icon-btn" data-view="grid" title="Bilder" aria-label="Bilderansicht"><span class="view-icon view-icon--grid"></span></button>
        <button type="button" class="icon-btn" data-view="list" title="Liste" aria-label="Listenansicht"><span class="view-icon view-icon--list"></span></button>
      </span>
      <button type="button" class="btn btn--primary btn--small" data-upload>↑ Hochladen</button>
      <input type="file" multiple hidden data-file accept="image/*,video/*,.pdf,.woff2,.woff">
    </div>

    <?php // Erscheint, sobald Dateien mit dem Kästchen links oben ausgewählt sind (media.js) ?>
    <div class="select-bar" data-select-bar hidden>
      <strong data-select-count></strong>
      <label class="select-bar__move">
        <span class="sr-only">Ausgewählte verschieben nach</span>
        <select data-select-move></select>
      </label>
      <button type="button" class="btn btn--small btn--ghost" data-select-all>Alle auswählen</button>
      <button type="button" class="btn btn--small btn--ghost" data-select-clear>Auswahl aufheben</button>
      <button type="button" class="btn btn--small btn--danger btn--ghost" data-select-delete>Löschen</button>
    </div>

    <div class="dropzone" data-dropzone>Dateien hierher ziehen oder «Hochladen» klicken · Bilder (JPG, PNG, WebP, GIF), Videos (MP4, WebM, MOV), Schriften (WOFF2), PDF</div>
  </div>

  <?php // Darunter auf gleicher Höhe: Ordner links, Dateien rechts ?>
  <aside class="library__side">
    <?php // rechter Rand: Breite der Ordnerliste ziehen (admin.js) ?>
    <div class="resize-handle resize-handle--left" data-resize="media_side" data-resize-var="--lib-side" data-resize-side="left" data-resize-min="140" data-resize-max="480" data-resize-default="0" title="Ziehen, um die Breite zu ändern (Doppelklick: automatisch)" aria-hidden="true"></div>
    <div id="library-folders">
    <div class="folders" data-folders></div>
    <div class="folders__new">
      <button type="button" class="btn btn--small btn--ghost" data-folder-new>+ Ordner</button>
      <form data-folder-form hidden class="inline-form">
        <input type="text" name="name" placeholder="Name des Ordners" maxlength="60" required>
        <button class="btn btn--small" type="submit">Anlegen</button>
      </form>
    </div>
    </div>
  </aside>

  <section>
    <div class="uploads-progress" data-progress></div>
    <div class="grid" data-grid></div>
    <p class="hint">Oranger Punkt = Alt-Text fehlt. Ordner mit Doppelklick öffnen. Verschieben oder löschen: Kästchen anklicken (mit Shift einen ganzen Bereich), dann oben einen Ordner wählen oder «Löschen». Verschieben geht auch durch Ziehen auf einen Ordner.</p>
  </section>
</div>
<?php admin_foot(['picker.js', 'media.js']);
