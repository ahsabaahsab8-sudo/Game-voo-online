<nav class="crumbs"><a href="<?= e(url('')) ?>">Home</a> &rsaquo; <span>Blog</span></nav>
<h1 class="page-title">Blog</h1>
<p class="muted lead">Tips, guides and ideas for getting more out of free online games.</p>
<?= ad('blog_list') ?>
<?php if ($posts): ?>
<div class="posts">
  <?php foreach ($posts as $p): ?>
  <a class="post-card" href="<?= e(url('blog/' . $p['slug'])) ?>">
    <?php if ($p['image']): ?><img loading="lazy" src="<?= e(asset($p['image'])) ?>" alt="<?= e($p['title']) ?>"><?php endif; ?>
    <span class="pc-body"><small><?= e(fmt_date($p['created_at'])) ?></small><b><?= e($p['title']) ?></b><span><?= e(excerpt($p['excerpt'] ?: $p['content'], 130)) ?></span></span>
  </a>
  <?php endforeach; ?>
</div>
<?= pagination($page, $pages, url('blog')) ?>
<?= ad('blog_bottom') ?>
<?php else: ?><div class="empty">No articles yet.</div><?php endif; ?>
