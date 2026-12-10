<section class="hero">
  <?php foreach ($featured as $i => $g): ?>
  <a class="hero-card <?= $i === 0 ? 'big' : '' ?>" href="<?= e(game_link($g)) ?>">
    <img src="<?= e(asset($g['thumb'])) ?>" alt="<?= e($g['title']) ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
    <span class="hero-shade"></span>
    <span class="hero-info"><?php if ($i === 0): ?><small>&#9733; Featured</small><?php endif; ?><b><?= e($g['title']) ?></b><?php if ($i === 0): ?><em>Play now &rarr;</em><?php endif; ?></span>
  </a>
  <?php endforeach; ?>
</section>

<div class="chips" aria-label="Categories">
  <?php foreach ($cats as $c): ?><a href="<?= e(cat_link($c)) ?>"><?= e($c['name']) ?> <small><?= (int)$c['n'] ?></small></a><?php endforeach; ?>
</div>

<?= ad('home') ?>

<section>
  <div class="sec-head"><h2>&#128293; New &amp; Trending Games</h2><a href="<?= e(url('games')) ?>">View all <?= (int)$total ?> games &rarr;</a></div>
  <?= game_grid($latestShow) ?>
</section>

<?= ad('home_mid') ?>

<section>
  <div class="sec-head"><h2>&#127942; Most Played</h2></div>
  <?= game_grid($popular, 'grid-sm') ?>
</section>

<?= ad('home_cat') ?>

<?php $ci = 1; foreach ($catRows as $cr): list($c, $gs) = $cr; ?>
<section>
  <div class="sec-head"><h2><?= e($c['name']) ?> Games</h2><a href="<?= e(cat_link($c)) ?>">See all &rarr;</a></div>
  <?= game_grid($gs, 'grid-sm') ?>
</section>
<?= ad('home_cat_' . $ci++) ?>
<?php endforeach; ?>

<?php if ($posts): ?>
<section>
  <div class="sec-head"><h2>&#128214; From the Blog</h2><a href="<?= e(url('blog')) ?>">All articles &rarr;</a></div>
  <div class="posts">
    <?php foreach ($posts as $p): ?>
    <a class="post-card" href="<?= e(url('blog/' . $p['slug'])) ?>">
      <?php if ($p['image']): ?><img loading="lazy" src="<?= e(asset($p['image'])) ?>" alt="<?= e($p['title']) ?>"><?php endif; ?>
      <span class="pc-body"><small><?= e(fmt_date($p['created_at'])) ?></small><b><?= e($p['title']) ?></b><span><?= e(excerpt($p['excerpt'] ?: $p['content'], 110)) ?></span></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?= ad('home_bottom') ?>

<section class="about-box prose"><?= fill_tokens(setting('home_about')) ?></section>
