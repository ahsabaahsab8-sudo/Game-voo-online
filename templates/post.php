<?php
echo jsonld(['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $post['title'], 'datePublished' => date('c', strtotime($post['created_at'])), 'image' => $post['image'] ? abs_url($post['image']) : null,
  'author' => ['@type' => 'Organization', 'name' => setting('site_name')], 'publisher' => ['@type' => 'Organization', 'name' => setting('site_name')], 'mainEntityOfPage' => abs_url('blog/' . $post['slug'])]);
?>
<nav class="crumbs"><a href="<?= e(url('')) ?>">Home</a> &rsaquo; <a href="<?= e(url('blog')) ?>">Blog</a> &rsaquo; <span><?= e($post['title']) ?></span></nav>
<article class="article">
  <h1 class="page-title"><?= e($post['title']) ?></h1>
  <p class="muted small">Published <?= e(fmt_date($post['created_at'])) ?> &middot; <?= e(setting('site_name')) ?></p>
  <?php if ($post['image']): ?><img class="article-img" src="<?= e(asset($post['image'])) ?>" alt="<?= e($post['title']) ?>"><?php endif; ?>
  <?= ad('article') ?>
  <div class="prose"><?= fill_tokens($post['content']) ?></div>
  <?= ad('article_bottom') ?>
</article>
<section>
  <div class="sec-head"><h2>&#127918; Play these games</h2><a href="<?= e(url('games')) ?>">All games &rarr;</a></div>
  <?= game_grid($games, 'grid-sm') ?>
</section>
<?php if ($others): ?>
<section>
  <div class="sec-head"><h2>More articles</h2></div>
  <div class="posts"><?php foreach ($others as $p): ?>
    <a class="post-card" href="<?= e(url('blog/' . $p['slug'])) ?>"><?php if ($p['image']): ?><img loading="lazy" src="<?= e(asset($p['image'])) ?>" alt="<?= e($p['title']) ?>"><?php endif; ?><span class="pc-body"><small><?= e(fmt_date($p['created_at'])) ?></small><b><?= e($p['title']) ?></b></span></a>
  <?php endforeach; ?></div>
</section>
<?php endif; ?>
