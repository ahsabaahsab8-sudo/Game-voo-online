<?php $site = setting('site_name'); ?>
<nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url('')) ?>">Home</a> &rsaquo; <?php if ($crumb): ?><a href="<?= e(url('games')) ?>">Games</a> &rsaquo; <span><?= e($crumb['name']) ?></span><?php else: ?><span><?= e($heading) ?></span><?php endif; ?></nav>
<h1 class="page-title"><?= e($heading) ?></h1>
<p class="muted lead"><?= e($intro) ?></p>
<?= ad('home') ?>
<?php if ($games): ?>
  <?= game_grid($games) ?>
  <?= ad('listing_bottom') ?>
  <?= pagination($page, $pages, $base) ?>
<?php else: ?>
  <div class="empty">No games found. <a href="<?= e(url('games')) ?>">Browse all games</a></div>
<?php endif; ?>
