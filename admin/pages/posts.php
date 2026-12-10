<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($act === 'delete' && (int)($_POST['id'] ?? 0)) {
        q('DELETE FROM posts WHERE id = ?', [(int)$_POST['id']]);
        flash('Article deleted.');
    } elseif ($act === 'seed_missing') {
        require_once ROOT . '/includes/schema.php';
        $added = seed_starter_posts(true);
        flash($added ? "$added starter article(s) added and published." : 'All 20 starter articles are already in your blog.');
    }
    redirect(aurl('posts'));
}
$list = rows('SELECT * FROM posts ORDER BY created_at DESC, id DESC');
?>
<div class="bar-row">
  <p class="muted"><b><?= count($list) ?></b> article(s). Articles appear at <code>/blog</code> and the latest articles are shown on the home page (configurable in Settings).</p>
  <div class="actions" style="margin:0">
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="seed_missing"><button class="btn btn-sm btn-ghost" type="submit">📚 Sync Starter Articles (20)</button></form>
    <a class="btn" href="<?= e(aurl('post_edit')) ?>">+ New article</a>
  </div>
</div>
<table class="tbl full"><thead><tr><th></th><th>Title</th><th>URL</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
<?php foreach ($list as $p): ?><tr><td width="64"><?php if ($p['image']): ?><img class="th" src="<?= e(asset($p['image'])) ?>" alt=""><?php endif; ?></td>
  <td><a href="<?= e(aurl('post_edit', ['id' => $p['id']])) ?>"><b><?= e($p['title']) ?></b></a></td><td class="muted small">/blog/<?= e($p['slug']) ?></td><td><?= badge($p['status'], 'Published', 'Draft') ?></td><td class="muted small"><?= e(fmt_date($p['created_at'])) ?></td>
  <td class="r nowrap"><a href="<?= e(aurl('post_edit', ['id' => $p['id']])) ?>">Edit</a> · <a href="<?= e(url('blog/' . $p['slug'])) ?>" target="_blank">View</a>
  <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"> · <button class="link-danger" data-confirm="Delete this article?">Delete</button></form></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="6" class="muted">No articles yet.</td></tr><?php endif; ?></tbody></table>
