<?php
$s = [
    ['Published games', (int)val('SELECT COUNT(*) FROM games WHERE status = 1'), 'games'],
    ['Hidden games', (int)val('SELECT COUNT(*) FROM games WHERE status = 0'), 'games'],
    ['Categories', (int)val('SELECT COUNT(*) FROM categories'), 'categories'],
    ['Articles', (int)val('SELECT COUNT(*) FROM posts'), 'posts'],
    ['Total plays', (int)val('SELECT COALESCE(SUM(plays),0) FROM games'), 'games'],
    ['Unread messages', (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0'), 'messages'],
];
$pool = 0;
$cat = json_decode((string)@file_get_contents(ROOT . '/data/catalog.json'), true) ?: [];
foreach ($cat as $g) { if (!game_exists($g['u'])) { $pool++; } }
$latest = rows('SELECT g.*, c.name cat FROM games g JOIN categories c ON c.id = g.category_id ORDER BY g.id DESC LIMIT 8');
$top = rows('SELECT title, slug, plays FROM games ORDER BY plays DESC LIMIT 5');
?>
<div class="cta">
  <div><h2>Add more games in one click</h2><p><?= (int)$pool ?> ready-to-install games are waiting in the built-in catalog, plus live feeds from GameMonetize, GameDistribution and GamePix.</p></div>
  <a class="btn" href="<?= e(aurl('fetch')) ?>">⬇️ Fetch Games</a>
</div>
<div class="stats"><?php foreach ($s as $x): ?><a class="stat" href="<?= e(aurl($x[2])) ?>"><b><?= number_format($x[1]) ?></b><span><?= e($x[0]) ?></span></a><?php endforeach; ?></div>
<div class="two">
  <section class="panel"><h3>Latest games</h3><table class="tbl"><?php foreach ($latest as $g): ?>
    <tr><td width="52"><img class="th" src="<?= e(asset($g['thumb'])) ?>" alt=""></td><td><a href="<?= e(aurl('game_edit', ['id' => $g['id']])) ?>"><?= e($g['title']) ?></a><br><small class="muted"><?= e($g['cat']) ?></small></td><td><?= badge($g['status']) ?></td></tr>
  <?php endforeach; ?></table></section>
  <section class="panel"><h3>Most played</h3><table class="tbl"><?php foreach ($top as $g): ?>
    <tr><td><a href="<?= e(url('game/' . $g['slug'])) ?>" target="_blank"><?= e($g['title']) ?></a></td><td class="r"><?= number_format($g['plays']) ?> plays</td></tr>
  <?php endforeach; ?></table>
  <h3 style="margin-top:22px">Quick links</h3>
  <p><a class="btn btn-sm" href="<?= e(aurl('post_edit')) ?>">+ New article</a> <a class="btn btn-sm" href="<?= e(aurl('game_edit')) ?>">+ Add game</a> <a class="btn btn-sm" href="<?= e(aurl('code')) ?>">AdSense code</a> <a class="btn btn-sm" href="<?= e(aurl('tools')) ?>">Sitemap</a></p></section>
</div>
