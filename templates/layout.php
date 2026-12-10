<?php
$site = setting('site_name', 'Gamevoo Online');
$accent = preg_match('/^#[0-9a-f]{6}$/i', setting('accent', '#2563eb')) ? setting('accent', '#2563eb') : '#2563eb';
$accent2 = preg_match('/^#[0-9a-f]{6}$/i', setting('accent2', '#0ea5e9')) ? setting('accent2', '#0ea5e9') : '#0ea5e9';
$defaultTheme = setting('default_theme', 'light') === 'dark' ? 'dark' : 'light';
$showToggle = setting('theme_toggle', '1') !== '0';
$title = $meta['title'] ?? setting('meta_title', $site);
$desc = $meta['description'] ?? setting('meta_description');
$canon = $meta['canonical'] ?? (site_origin() . strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
$logo = setting('logo'); $fav = setting('favicon') ?: 'assets/img/favicon.svg';
$ogImg = $meta['image'] ?? ($logo ? abs_url($logo) : abs_url('assets/img/post-1.svg'));
$cats = nav_categories();
$fpages = rows('SELECT slug, title FROM pages WHERE footer = 1 ORDER BY sort, id');
$q = trim((string)($_GET['q'] ?? ''));
?><!DOCTYPE html>
<html lang="en" data-theme="<?= e($defaultTheme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($meta['home'])): ?><meta name="keywords" content="<?= e(setting('meta_keywords')) ?>"><?php endif; ?>
<meta name="robots" content="<?= e($meta['robots'] ?? 'index,follow,max-image-preview:large') ?>">
<link rel="canonical" href="<?= e($canon) ?>">
<meta property="og:site_name" content="<?= e($site) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<meta property="og:type" content="<?= ($meta['type'] ?? '') === 'article' ? 'article' : 'website' ?>">
<meta property="og:image" content="<?= e($ogImg) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="<?= e($accent) ?>">
<link rel="icon" href="<?= e(asset($fav)) ?>">
<link rel="apple-touch-icon" href="<?= e(asset($fav)) ?>">
<?php if ($showToggle): ?><script>try{var t=localStorage.getItem('theme');if(t==='light'||t==='dark')document.documentElement.setAttribute('data-theme',t)}catch(e){}</script><?php endif; ?>
<style>:root{--accent:<?= e($accent) ?>;--accent2:<?= e($accent2) ?>}</style>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= APP_VERSION ?>">
<?= jsonld(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $site, 'url' => abs_url(''), 'potentialAction' => ['@type' => 'SearchAction', 'target' => abs_url('search') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']]) ?>
<?= head_code() ?>
</head>
<body>
<header class="site-header">
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('')) ?>" aria-label="<?= e($site) ?>">
      <?php if ($logo): ?><img src="<?= e(asset($logo)) ?>" alt="<?= e($site) ?>" class="logo-img">
      <?php else: ?><img src="<?= e(asset($fav)) ?>" alt="" width="34" height="34" class="brand-icon"><span class="brand-text"><?= e($site) ?></span><?php endif; ?>
    </a>
    <form class="search" action="<?= e(url('search')) ?>" method="get" role="search">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search games..." aria-label="Search games" autocomplete="off" maxlength="60">
      <button type="submit" aria-label="Search">&#128269;</button>
    </form>
    <?php if ($showToggle): ?><button class="icon-btn" id="themeBtn" type="button" aria-label="Toggle light/dark theme">&#9728;</button><?php endif; ?>
    <button class="icon-btn menu-btn" id="menuBtn" type="button" aria-label="Menu" aria-expanded="false">&#9776;</button>
  </div>
  <nav class="main-nav" id="mainNav">
    <div class="wrap nav-in">
      <a href="<?= e(url('')) ?>">Home</a>
      <a href="<?= e(url('games')) ?>">All Games</a>
      <?php foreach (array_slice($cats, 0, 7) as $c): ?><a href="<?= e(cat_link($c)) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
      <?php if (count($cats) > 7): ?>
      <details class="more"><summary>More &#9662;</summary><div class="more-list"><?php foreach (array_slice($cats, 7) as $c): ?><a href="<?= e(cat_link($c)) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></div></details>
      <?php endif; ?>
      <a href="<?= e(url('blog')) ?>">Blog</a>
    </div>
  </nav>
</header>
<?= ad('header') ? '<div class="wrap">' . ad('header') . '</div>' : '' ?>
<main class="wrap main"><?= $content ?></main>
<?= ad('footer') ? '<div class="wrap">' . ad('footer') . '</div>' : '' ?>
<footer class="site-footer">
  <div class="wrap foot-grid">
    <div>
      <div class="brand-foot"><?php if ($logo): ?><img src="<?= e(asset($logo)) ?>" alt="<?= e($site) ?>" class="logo-img"><?php else: ?><span class="brand-foot-wrap"><img src="<?= e(asset($fav)) ?>" alt="" width="28" height="28" class="brand-icon"><b><?= e($site) ?></b></span><?php endif; ?></div>
      <p class="muted"><?= e(setting('tagline')) ?></p>
      <?php if (trim(setting('footer_text')) !== ''): ?><p class="muted small"><?= fill_tokens(setting('footer_text')) ?></p><?php endif; ?>
    </div>
    <div><h4>Categories</h4><?php foreach (array_slice($cats, 0, 8) as $c): ?><a href="<?= e(cat_link($c)) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></div>
    <div><h4>Explore</h4><a href="<?= e(url('games')) ?>">All Games</a><a href="<?= e(url('blog')) ?>">Blog</a><a href="<?= e(url('sitemap.xml')) ?>">Sitemap</a></div>
    <div><h4>Information</h4><?php foreach ($fpages as $fp): ?><a href="<?= e(url($fp['slug'])) ?>"><?= e($fp['title']) ?></a><?php endforeach; ?></div>
  </div>
  <div class="wrap copy">&copy; <?= date('Y') ?> <?= e($site) ?>. All rights reserved. Game titles and images belong to their respective owners. Developed by <a class="dev-credit" href="<?= e(DEV_URL) ?>" target="_blank" rel="noopener"><?= e(DEV_NAME) ?></a></div>
</footer>
<script src="<?= e(url('assets/js/app.js')) ?>?v=<?= APP_VERSION ?>" defer></script>
<?= body_end_code() ?>
</body>
</html>
