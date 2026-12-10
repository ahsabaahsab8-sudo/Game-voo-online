<?php
$site = setting('site_name');
$crumbs = [['Home', abs_url('')], [$g['cat_name'], abs_url('category/' . $g['cat_slug'])], [$g['title'], abs_url('game/' . $g['slug'])]];
echo jsonld(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(function ($c, $i) { return ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]]; }, $crumbs, array_keys($crumbs))]);
echo jsonld(['@context' => 'https://schema.org', '@type' => 'VideoGame', 'name' => $g['title'], 'description' => excerpt($g['description'], 300), 'image' => asset($g['thumb']), 'url' => abs_url('game/' . $g['slug']), 'genre' => $g['cat_name'], 'gamePlatform' => 'Web Browser', 'applicationCategory' => 'Game', 'operatingSystem' => 'Any', 'inLanguage' => 'en']);
?>
<nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url('')) ?>">Home</a> &rsaquo; <a href="<?= e(url('category/' . $g['cat_slug'])) ?>"><?= e($g['cat_name']) ?></a> &rsaquo; <span><?= e($g['title']) ?></span></nav>
<div class="game-layout">
  <div class="game-main">
    <h1 class="page-title"><?= e($g['title']) ?></h1>
    <?= ad('game_top') ?>
    <div class="player" id="player" data-src="<?= e(frame_src($g)) ?>">
      <div class="cover" style="background-image:url('<?= e(asset($g['banner'] ?: $g['thumb'])) ?>')">
        <div class="cover-in">
          <img src="<?= e(asset($g['thumb'])) ?>" alt="<?= e($g['title']) ?>" width="200" height="150">
          <button type="button" class="btn-play" id="playBtn">&#9654; Play Now</button>
          <small>Free &middot; No download &middot; Plays in your browser</small>
        </div>
      </div>
    </div>
    <div class="player-bar">
      <span class="muted">&#127918; <?= e(fmt_num($g['plays'])) ?> plays &middot; <a href="<?= e(url('category/' . $g['cat_slug'])) ?>"><?= e($g['cat_name']) ?></a></span>
      <span><button type="button" class="btn-sm" id="reloadBtn">&#8635; Reload</button> <button type="button" class="btn-sm" id="fsBtn">&#9974; Fullscreen</button></span>
    </div>
    <?= ad('game_below') ?>
    <section class="prose box">
      <h2>About <?= e($g['title']) ?></h2>
      <?php foreach (preg_split('/\n{2,}/', trim($g['description'])) as $para): if (trim($para) === '') { continue; } ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?>
      <p class="muted small">Category: <a href="<?= e(url('category/' . $g['cat_slug'])) ?>"><?= e($g['cat_name']) ?></a> &middot; Platform: Web browser (desktop &amp; mobile)</p>
    </section>
  </div>
  <aside class="game-side">
    <?= ad('game_side') ?>
    <h3>More games you may like</h3>
    <div class="grid grid-side"><?php foreach (array_slice($related, 0, 6) as $r) { echo game_card($r); } ?></div>
    <?= ad('game_side_bottom') ?>
  </aside>
</div>
<?= ad('game_related') ?>
<section>
  <div class="sec-head"><h2>Related games</h2></div>
  <?= game_grid(array_slice($related, 6), 'grid-sm') ?>
</section>
