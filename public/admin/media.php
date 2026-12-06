<?php
/** Mediathek: Bilder, Videos, Schriften hochladen und ordnen */
require __DIR__ . '/_init.php';
require_login();

admin_head('Mediathek', 'media');
?>
<div class="library" data-library>
  <?php // Eine Leiste: links Hochladen, Umschalter «Ordner / Alle Medien» und «+ Ordner», rechts «Finden» und Bilder/Liste ?>
  <div class="lib-toolbar">
    <div class="lib-toolbar__group" role="group" aria-label="Aktionen">
      <button type="button" class="btn btn--primary btn--small" data-upload title="Oder Dateien einfach ins Fenster ziehen">↑ Hochladen</button>
      <input type="file" multiple hidden data-file accept="image/*,video/*,.pdf,.woff2,.woff">
      <?php // «Ordner» zeigt alle Ordner als Kacheln (ein Klick öffnet), «Alle Medien» alle Dateien ?>
      <span class="mode-switch" role="group" aria-label="Ansicht der Mediathek">
        <button type="button" data-mode="folders">Ordner</button>
        <button type="button" data-mode="all">Alle Medien</button>
      </span>
      <button type="button" class="btn btn--small btn--ghost" data-folder-new>+ Ordner</button>
      <form data-folder-form hidden class="inline-form">
        <input type="text" name="name" placeholder="Name des Ordners" maxlength="60" required aria-label="Name des neuen Ordners">
        <button class="btn btn--small" type="submit">Anlegen</button>
      </form>
    </div>
    <div class="lib-toolbar__group" role="group" aria-label="Finden">
      <input type="search" placeholder="Suchen …" aria-label="Suchen" data-search>
      <select aria-label="Dateiart" data-kind>
        <option value="all">Alle Arten</option>
        <option value="image">Bilder</option>
        <option value="video">Videos</option>
        <option value="font">Schriften</option>
        <option value="file">PDF</option>
      </select>
      <select aria-label="Filter" data-status>
        <option value="all">Alle Dateien</option>
        <option value="noalt">Alt-Text fehlt</option>
        <option value="unused">Nicht verwendet</option>
      </select>
      <select aria-label="Sortierung" data-sort>
        <option value="new">Neueste zuerst</option>
        <option value="old">Älteste zuerst</option>
        <option value="name">Name A–Z</option>
      </select>
      <?php // Umschalter Bilder / Liste ganz rechts ?>
      <span class="view-switch" role="group" aria-label="Ansicht">
        <button type="button" class="icon-btn" data-view="grid" title="Bilder" aria-label="Bilderansicht"><span class="view-icon view-icon--grid"></span></button>
        <button type="button" class="icon-btn" data-view="list" title="Liste" aria-label="Listenansicht"><span class="view-icon view-icon--list"></span></button>
      </span>
    </div>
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

  <?php // Ablagefläche: erscheint nur, während Dateien ins Fenster gezogen werden (media.js, Klasse is-drop) ?>
  <div class="dropzone" data-dropzone aria-hidden="true">Loslassen zum Hochladen · Bilder (JPG, PNG, WebP, GIF), Videos (MP4, WebM, MOV), Schriften (WOFF2), PDF</div>

  <section>
    <?php // Direkt über den Medien: Pfad «Alle Ordner › Name» mit Umbenennen und Löschen (bzw. Anzahl) ?>
    <div class="library__bar">
      <nav class="crumbs" aria-label="Pfad" data-crumbs></nav>
      <span data-folder-tools hidden class="row">
        <button type="button" class="btn btn--small btn--ghost" data-folder-rename>Umbenennen</button>
        <button type="button" class="btn btn--small btn--ghost btn--danger" data-folder-delete>Ordner löschen</button>
      </span>
    </div>
    <div class="uploads-progress" data-progress></div>
    <div class="grid" data-grid></div>
    <p class="hint">Oranger Punkt = Alt-Text fehlt. Mehrere Dateien verschieben oder löschen: Kästchen anklicken (mit Shift einen ganzen Bereich), dann oben einen Ordner wählen. Verschieben geht auch durch Ziehen auf einen Ordner.</p>
  </section>
</div>
<?php admin_foot(['picker.js', 'media.js']);
