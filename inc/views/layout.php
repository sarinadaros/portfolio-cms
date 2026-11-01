<?php
/** Grundgerüst jeder Seite: Kopf, Navigation, Inhalt, Footer */

$siteTitle = (string) setting('site_title');
if ($view === 'notfound') {
    $pageTitle = t('not_found') . ' – ' . $siteTitle;
    $description = '';
} else {
    $pageTitle = entry_page_title($entry);
    $description = entry_description($entry);
}
$shareImage = entry_share_image($entry);
$favicon = media_get((int) setting('favicon_id'));
$logo = media_get((int) setting('logo_id'), 'image');

$bodyClass = 'view-' . $view;
if (setting('animations')) {
    $bodyClass .= ' anim'; // Animationen beim Scrollen (site.js, site.css «Animationen»)
}
if (setting('header_sticky')) {
    $bodyClass .= ' header-sticky';
}
// Startseite: Herz-Intro bei jedem Laden (site.css «Startseite», site.js)
$isHome = $view === 'page' && ($entry['slug'] ?? '') === 'home';
if ($isHome) {
    $bodyClass .= ' is-home';
}
$introHeart = $isHome && setting('animations') ? media_get((int) setting('favicon_id'), 'image') : null;
?>
<!doctype html>
<html lang="<?= lang() === 'en' ? 'en' : 'de-CH' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<?php if ($description !== ''): ?><meta name="description" content="<?= e(mb_substr($description, 0, 300)) ?>"><?php endif; ?>
<?php if (entry_noindex($entry)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<?php if ($entry): ?>
<link rel="canonical" href="<?= e(full_url(entry_url($entry))) ?>">
<?php if (en_enabled()): ?>
<link rel="alternate" hreflang="de" href="<?= e(full_url(entry_url($entry, 'de'))) ?>">
<link rel="alternate" hreflang="en" href="<?= e(full_url(entry_url($entry, 'en'))) ?>">
<?php endif; ?>
<?php // Teilen-Vorschau (Facebook, LinkedIn, WhatsApp, X) ?>
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:type" content="<?= $entry['type'] === 'project' ? 'article' : 'website' ?>">
<meta property="og:url" content="<?= e(full_url(entry_url($entry))) ?>">
<meta property="og:site_name" content="<?= e($siteTitle) ?>">
<meta property="og:locale" content="<?= lang() === 'en' ? 'en_US' : 'de_CH' ?>">
<?php if ($description !== ''): ?><meta property="og:description" content="<?= e(mb_substr($description, 0, 300)) ?>"><?php endif; ?>
<?php if ($shareImage): ?>
<?php [$shareWidth, $shareHeight] = media_src_size($shareImage, 1600); ?>
<meta property="og:image" content="<?= e(full_url(media_src($shareImage, 1600))) ?>">
<?php if ($shareWidth && $shareHeight): ?>
<meta property="og:image:width" content="<?= $shareWidth ?>">
<meta property="og:image:height" content="<?= $shareHeight ?>">
<?php endif; ?>
<?php if (tr($shareImage['alt']) !== ''): ?><meta property="og:image:alt" content="<?= e(tr($shareImage['alt'])) ?>"><?php endif; ?>
<?php endif; ?>
<meta name="twitter:card" content="<?= $shareImage ? 'summary_large_image' : 'summary' ?>">
<?php endif; ?>
<?php if ($view !== 'notfound'): ?>
<?php // Strukturierte Daten für Google (wer du bist, was das Projekt ist). Wird nicht ausgeführt, nur gelesen. ?>
<script type="application/ld+json"><?= json_encode(structured_data($entry), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
<?php if ($favicon): ?><link rel="icon" href="<?= e(media_src($favicon, 800)) ?>"><?php endif; ?>
<script src="<?= e(asset('assets/js/early.js')) ?>"></script>
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
<?php require ROOT . '/inc/views/design.php'; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php if ($introHeart): ?><div class="home-intro" data-home-intro aria-hidden="true"><?= img_tag($introHeart, '64px', '', 'home-intro__heart', false) ?></div><?php endif; ?>
<a class="skip" href="#main"><?= e(t('skip')) ?></a>

<header class="site-header" data-header>
  <div class="site-header__inner">
    <a class="logo" href="<?= e(lurl('')) ?>">
      <?php if ($logo): ?>
        <?= img_tag($logo, '200px', $siteTitle, 'logo__img', false) ?>
      <?php else: ?>
        <?= e($siteTitle) ?>
      <?php endif; ?>
    </a>

    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-menu-toggle>
      <span class="menu-toggle__lines" aria-hidden="true"></span>
      <span class="sr-only"><?= e(t('menu')) ?></span>
    </button>

    <nav class="site-nav" id="site-nav" data-nav>
      <ul>
        <?php foreach (menu_links() as $link): ?>
          <?php
          // Aktiv: die aktuelle Seite – bei Projekten auch der Menüpunkt «Projekte»
          $active = $entry && ($entry['id'] === $link['entry_id'] || ($entry['type'] === 'project' && $link['slug'] === 'projekte'));
          $attrs = $active ? ' aria-current="page"' : '';
          $attrs .= $link['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '';
          $attrs .= $link['button'] ? ' class="button button--primary"' : '';
          ?>
          <li><a href="<?= e($link['href']) ?>"<?= $attrs ?>><?= e($link['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php if (en_enabled()): ?>
        <div class="lang-switch">
          <?php foreach (['de' => 'DE', 'en' => 'EN'] as $l => $label): ?>
            <a href="<?= e($entry ? entry_url($entry, $l) : lurl('', $l)) ?>" hreflang="<?= $l ?>"<?= lang() === $l ? ' aria-current="true"' : '' ?>><?= $label ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main id="main" class="site-main">
<?php require ROOT . '/inc/views/' . $view . '.php'; ?>
</main>

<footer class="site-footer">
  <?php // Footer aus Blöcken, bearbeitet unter «Footer» im Admin ?>
  <?= render_blocks(footer_blocks()) ?>
</footer>

<?php
// Kontakt-Knopf unten rechts: nur mit Kontaktseite, nicht auf der Kontaktseite selbst (Ein-/Ausblenden in site.js)
$contactUrl = setting('float_contact') ? contact_page_url() : '';
if ($contactUrl !== '' && (!$entry || entry_url($entry) !== $contactUrl)): ?>
  <a class="float-contact button button--primary<?= $admin ? ' float-contact--admin' : '' ?>" href="<?= e($contactUrl) ?>" data-float-contact>
    <?php // Herz aus dem Logo, in der Farbe der Schrift ?>
    <svg class="float-contact__heart" viewBox="0 0 23.39 24.17" aria-hidden="true" focusable="false"><path fill="currentColor" d="M22.59,14.65c-2.14,4.52-7,6.88-11.52,8.55-1.5.55-3.01.93-4.59.98-3.890.12-5.19-4.05-5.83-7.47C-.12,12.6-.54,8.14,1.35,4.29c.83-1.68,2.01-3.1,3.67-3.870,1.38-.64,2.85-.58,4.11.31,2.15,1.5,3.24,3.95,4.15,6.36,2.53-.53,5.28-.95,7.63.12,2.91,1.24,2.94,4.77,1.68,7.43Z"/></svg>
    <span><?= e(t('contact')) ?></span>
  </a>
<?php endif; ?>

<?php if ($admin): ?>
  <?php // Leiste unten rechts, nur wenn du angemeldet bist ?>
  <div class="admin-bar">
    <?php if (!empty($preview)): ?>
      <span class="admin-bar__draft">Vorschau – noch nicht gespeichert</span>
    <?php elseif ($entry && $entry['status'] !== 'published'): ?>
      <span class="admin-bar__draft">Entwurf – nur für dich sichtbar</span>
    <?php endif; ?>
    <?php if ($entry): ?>
      <a href="<?= e(url('admin/edit.php?id=' . $entry['id'])) ?>">Bearbeiten</a>
    <?php endif; ?>
    <a href="<?= e(url('admin/')) ?>">Admin</a>
  </div>
<?php endif; ?>

<div class="lightbox" data-lightbox-root hidden role="dialog" aria-modal="true" aria-label="Bild">
  <button class="lightbox__close" type="button" data-lb-close aria-label="<?= e(t('close')) ?>">×</button>
  <button class="lightbox__nav lightbox__nav--prev" type="button" data-lb-prev aria-label="<?= e(t('prev')) ?>">‹</button>
  <figure class="lightbox__figure"><img alt="" data-lb-img><figcaption data-lb-caption></figcaption></figure>
  <button class="lightbox__nav lightbox__nav--next" type="button" data-lb-next aria-label="<?= e(t('next')) ?>">›</button>
  <p class="lightbox__count" data-lb-count></p>
</div>

<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
