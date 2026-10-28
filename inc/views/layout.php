<?php
/** Grundgerüst jeder Seite: Kopf, Navigation, Inhalt, Footer */

$siteTitle = (string) setting('site_title');
if ($view === 'notfound') {
    $pageTitle = t('not_found') . ' – ' . $siteTitle;
    $description = '';
} else {
    $isHome = $entry['type'] === 'page' && $entry['slug'] === 'home';
    $seoTitle = tr($entry['seo']['title'] ?? []);
    $pageTitle = $seoTitle !== '' ? $seoTitle : ($isHome ? $siteTitle . ' – ' . tr(setting('tagline')) : entry_title($entry) . ' – ' . $siteTitle);
    $description = tr($entry['seo']['description'] ?? []) ?: (blocks_intro_text($entry['blocks']) ?: tr(setting('meta_description')));
}
$shareImage = $entry ? (entry_cover($entry) ?? media_get((int) setting('share_image_id'))) : media_get((int) setting('share_image_id'));
$favicon = media_get((int) setting('favicon_id'));
$logo = media_get((int) setting('logo_id'));

$bodyClass = 'view-' . $view;
if (setting('header_sticky')) {
    $bodyClass .= ' header-sticky';
}
if (!setting('animations')) {
    $bodyClass .= ' no-anim';
}
$currentPath = $entry ? entry_url($entry) : lurl('');
?>
<!doctype html>
<html lang="<?= e(lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<?php if ($description !== ''): ?><meta name="description" content="<?= e(mb_substr($description, 0, 300)) ?>"><?php endif; ?>
<?php if (setting('noindex') || ($entry && $entry['status'] !== 'published')): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<?php if ($entry): ?>
<link rel="canonical" href="<?= e(absolute_url(substr(entry_url($entry), strlen(base())))) ?>">
<?php if (en_enabled()): ?>
<link rel="alternate" hreflang="de" href="<?= e(absolute_url(substr(entry_url($entry, 'de'), strlen(base())))) ?>">
<link rel="alternate" hreflang="en" href="<?= e(absolute_url(substr(entry_url($entry, 'en'), strlen(base())))) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:type" content="website">
<?php if ($description !== ''): ?><meta property="og:description" content="<?= e(mb_substr($description, 0, 300)) ?>"><?php endif; ?>
<?php if ($shareImage): ?><meta property="og:image" content="<?= e(absolute_url(substr(media_src($shareImage, 1600), strlen(base())))) ?>"><?php endif; ?>
<?php endif; ?>
<?php if ($favicon): ?><link rel="icon" href="<?= e(media_src($favicon, 800)) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
<?php require ROOT . '/inc/views/design.php'; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip" href="#main"><?= e(t('skip')) ?></a>

<header class="site-header" data-header>
  <div class="site-header__inner">
    <a class="logo" href="<?= e(lurl('')) ?>">
      <?php if ($logo && $logo['kind'] === 'image'): ?>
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
  <div class="site-footer__inner">
    <p class="site-footer__text"><?= nl2br(e(tr(setting('footer_text')))) ?></p>
    <?php $socials = array_filter((array) setting('socials', []), fn ($s) => !empty($s['url'])); ?>
    <?php if ($socials || setting('contact_email')): ?>
      <ul class="site-footer__links">
        <?php if (setting('contact_email')): ?>
          <li><a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></li>
        <?php endif; ?>
        <?php foreach ($socials as $s): ?>
          <li><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener"><?= e($s['label'] ?: $s['url']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php $footer = footer_pages(); ?>
    <?php if ($footer): ?>
      <ul class="site-footer__legal">
        <?php foreach ($footer as $p): ?>
          <li><a href="<?= e(entry_url($p)) ?>"><?= e(entry_title($p)) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</footer>

<?php if ($admin): ?>
  <div class="admin-bar">
    <?php if (!empty($preview)): ?><span class="admin-bar__draft">Vorschau – noch nicht gespeichert</span>
    <?php elseif ($entry && $entry['status'] !== 'published'): ?><span class="admin-bar__draft">Entwurf – nur für dich sichtbar</span><?php endif; ?>
    <?php if ($entry): ?><a href="<?= e(url('admin/edit.php?id=' . $entry['id'])) ?>">Bearbeiten</a><?php endif; ?>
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

<?php if (setting('smooth_scroll')): ?>
<script src="<?= e(asset('assets/js/vendor/lenis.min.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
