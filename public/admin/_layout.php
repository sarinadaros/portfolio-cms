<?php
/** Gerüst des Admin-Bereichs: Seitenleiste links, Inhalt rechts */

function admin_head(string $title, string $active = '', array $opts = []): void
{
    $bare = !empty($opts['bare']);
    $GLOBALS['admin_bare'] = $bare;
    ?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Admin</title>
<link rel="stylesheet" href="<?= e(asset('admin/assets/admin.css')) ?>">
<script type="application/json" id="cms-config"><?= json_encode([
    'base' => base(),
    'csrf' => session_status() === PHP_SESSION_ACTIVE ? csrf_token() : '',
    'en' => en_enabled(),
], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</head>
<?php $viewer = !$bare && is_logged_in() && is_viewer(); ?>
<?php $inSettingsPage = in_array($active, ['settings', 'brand', 'templates', 'categories'], true); // Einstellungen: Bereiche in einer Box (admin.js) ?>
<body class="<?= $bare ? 'is-bare' : 'has-sidebar' ?><?= $viewer ? ' is-viewer' : '' ?><?= $inSettingsPage ? ' in-settings' : '' ?>">
<?php if (!$bare): ?>
<?php admin_sidebar($active); ?>
<div class="main">
  <header class="topbar">
    <button class="topbar__menu" type="button" data-sidebar-toggle aria-label="Navigation öffnen">☰</button>
    <h1 class="topbar__title"><?= e($title) ?></h1>
    <?php // Suche im ganzen Admin (admin.js); Cmd + K springt hierher ?>
    <div class="admin-search" data-admin-search>
      <input type="search" placeholder="Suchen …  ⌘K" aria-label="Im Admin suchen" autocomplete="off" data-admin-search-input>
      <div class="admin-search__results" role="listbox" hidden data-admin-search-results></div>
    </div>
    <a class="topbar__link topbar__link--site" href="<?= e(url('')) ?>" target="_blank" rel="noopener" title="Website in neuem Tab öffnen">Website ↗</a>
    <?php $profileName = trim((string) (current_user()['name'] ?? '')) ?: trim((string) (setting('profile')['name'] ?? '')); ?>
    <a class="topbar__link" href="<?= e(url('admin/profile.php')) ?>" title="Profil und Benutzer"<?= $active === 'profile' ? ' aria-current="page"' : '' ?>><?= e($profileName !== '' ? $profileName : 'Profil') ?></a>
    <?php if (!empty($opts['actions'])): ?><div class="topbar__actions"><?= $opts['actions'] ?></div><?php endif; ?>
  </header>
  <?php if ($viewer): ?>
    <div class="flash flash--warn viewer-note">Nur Ansicht: Mit diesem Zugang kannst du alles anschauen, aber nichts ändern.</div>
  <?php endif; ?>
  <?php foreach (take_flashes() as $f): ?>
    <div class="flash flash--<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
  <div class="content">
<?php else: ?>
<div class="bare">
<?php endif;
}

/**
 * Feld «aus der Mediathek wählen» mit Vorschau (z. B. Logo, Favicon).
 * Das Skript dazu steht in assets/settings.js (data-media-pick).
 */
function admin_media_pick(string $name, int $value, string $label, string $kind = 'image', string $hint = ''): string
{
    $m = media_get($value);
    $preview = '–';
    if ($m) {
        $preview = $m['kind'] === 'image' ? '<img src="' . e($m['thumb']) . '" alt="">' : e($m['original_name']);
    }
    ob_start(); ?>
    <div class="field" data-media-pick data-kind="<?= e($kind) ?>">
      <span class="field__label"><?= e($label) ?></span>
      <div class="media-pick">
        <span class="media-pick__img" data-preview><?= $preview ?></span>
        <input type="hidden" name="<?= e($name) ?>" value="<?= $value ?>">
        <div class="row">
          <button type="button" class="btn btn--small" data-pick>Wählen</button>
          <button type="button" class="btn btn--small btn--ghost" data-clear <?= $m ? '' : 'hidden' ?>>Entfernen</button>
        </div>
      </div>
      <?php if ($hint !== ''): ?><p class="hint"><?= e($hint) ?></p><?php endif; ?>
    </div>
    <?php return ob_get_clean();
}

function admin_foot(array $scripts = []): void
{
    ?>
  </div>
<?php if (empty($GLOBALS['admin_bare'])): ?></div><?php endif; ?>
<script src="<?= e(asset('admin/assets/admin.js')) ?>"></script>
<?php foreach ($scripts as $s): ?>
<script src="<?= e(asset('admin/assets/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

function admin_sidebar(string $active): void
{
    // Beim Bearbeiten: «Seiten» bzw. «Projekte» in der Sidebar markieren
    $currentType = $active === 'edit' ? (string) q('SELECT type FROM entries WHERE id = ?', [(int) ($_GET['id'] ?? 0)])->fetchColumn() : '';
    $link = fn (string $key, string $href, string $label) => '<a href="' . e(url($href)) . '"' . ($active === $key ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    ?>
<aside class="sidebar" data-sidebar>
  <div class="sidebar__head">
    <a class="sidebar__brand" href="<?= e(url('admin/')) ?>" title="Übersicht: alle Seiten und Projekte, Reihenfolge"<?= $active === 'overview' ? ' aria-current="page"' : '' ?>><?= e(setting('site_title')) ?></a>
  </div>
  <nav class="sidebar__nav">
    <?php
    // «Inhalte» klappt auf und zu wie «Einstellungen». Darunter Seiten, Projekte, Header und Footer.
    // Die Übersichtsseite (Reihenfolge der Seiten und Projekte) erreicht man über den Namen der Website ganz oben
    // und nach dem Anmelden. Offen, wenn gerade eine dieser Seiten offen ist (sonst merkt sich admin.js den Zustand).
    $inOverview = in_array($active, ['overview', 'edit', 'menu', 'footer', 'new'], true);
    ?>
    <?php // «Inhalte» wie «Einstellungen»: die ganze Zeile klappt auf und zu ?>
    <button type="button" class="sidebar__navtoggle<?= $inOverview ? ' is-active' : '' ?>" aria-expanded="<?= $inOverview ? 'true' : 'false' ?>" aria-controls="sidebar-overview" data-group-toggle="overview">
      <span>Inhalte</span><svg viewBox="0 0 12 8" aria-hidden="true"><path d="M1 1.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
    </button>
    <div id="sidebar-overview" class="sidebar__sub sidebar__sub--overview"<?= $inOverview ? '' : ' hidden' ?>>

    <?php // Seiten und Projekte führen zur Übersicht (dort Liste, Reihenfolge und «+ Neu»); Header und Footer eigene Seiten ?>
    <a href="<?= e(url('admin/')) ?>#seiten"<?= $currentType === 'page' ? ' aria-current="page"' : '' ?>>Seiten</a>
    <a href="<?= e(url('admin/')) ?>#projekte"<?= $currentType === 'project' ? ' aria-current="page"' : '' ?>>Projekte</a>
    <?= $link('menu', 'admin/menu.php', 'Header') ?>
    <?= $link('footer', 'admin/footer.php', 'Footer') ?>
    </div><?php // Ende «Inhalte» ?>

    <?php // Drei Abschnitte, getrennt durch Linien: Inhalte (oben) | Mediathek | Einstellungen und Papierkorb ?>
    <div class="sidebar__group sidebar__group--tools">
      <?= $link('media', 'admin/media.php', 'Mediathek') ?>
    </div>

    <div class="sidebar__group sidebar__group--tools">
      <?php
      $settingsPages = ['settings' => ['admin/settings.php', 'Allgemein'], 'brand' => ['admin/brand.php', 'Corporate Design Manual'],
          'templates' => ['admin/templates.php', 'Vorlagen'], 'categories' => ['admin/categories.php', 'Kategorien']];
      $inSettings = isset($settingsPages[$active]); // offen, wenn gerade eine dieser Seiten offen ist (sonst merkt sich admin.js den Zustand)
      ?>
      <button type="button" class="sidebar__navtoggle<?= $inSettings ? ' is-active' : '' ?>" aria-expanded="<?= $inSettings ? 'true' : 'false' ?>" aria-controls="sidebar-settings" data-group-toggle="settings">
        <span>Einstellungen</span><svg viewBox="0 0 12 8" aria-hidden="true"><path d="M1 1.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
      </button>
      <div id="sidebar-settings" class="sidebar__sub"<?= $inSettings ? '' : ' hidden' ?>>
        <?php foreach ($settingsPages as $key => [$href, $label]) echo $link($key, $href, $label); ?>
      </div>
      <?php $trashCount = (int) q('SELECT COUNT(*) FROM entries WHERE deleted_at IS NOT NULL')->fetchColumn(); ?>
      <?= $link('trash', 'admin/trash.php', 'Papierkorb' . ($trashCount ? ' (' . $trashCount . ')' : '')) ?>
    </div>
  </nav>
  <form class="sidebar__foot" method="post" action="<?= e(url('admin/logout.php')) ?>">
    <?= csrf_field() ?>
    <button type="submit" class="linkbtn">Abmelden</button>
  </form>
  <?php // Rand rechts: ziehen, um die Seitenleiste breiter oder schmaler zu machen (admin.js) ?>
  <div class="sidebar__resize" data-sidebar-resize title="Ziehen, um die Breite zu ändern (Doppelklick: Standard)" aria-hidden="true"></div>
</aside>
<div class="sidebar-backdrop" data-sidebar-toggle></div>
<?php
}
