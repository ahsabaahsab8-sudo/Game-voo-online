<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['act'] ?? '') === 'delete' && $id) {
        if (val('SELECT is_system FROM pages WHERE id = ?', [$id])) { flash('Built-in pages can be edited but not deleted.', 'err'); } else { q('DELETE FROM pages WHERE id = ?', [$id]); flash('Page deleted.'); }
    }
    redirect(aurl('pages'));
}
$list = rows('SELECT * FROM pages ORDER BY sort, id');
?>
<div class="bar-row"><p class="muted">These pages are linked in your site footer. Click <b>Edit</b> to change any text (tokens like <code>{site_name}</code> and <code>{email}</code> fill in automatically).</p><a class="btn" href="<?= e(aurl('page_edit')) ?>">+ New page</a></div>
<table class="tbl full"><thead><tr><th>Title</th><th>URL</th><th>In footer</th><th></th></tr></thead><tbody>
<?php foreach ($list as $p): ?><tr><td><a href="<?= e(aurl('page_edit', ['id' => $p['id']])) ?>"><b><?= e($p['title']) ?></b></a></td><td class="muted small">/<?= e($p['slug']) ?></td><td><?= $p['footer'] ? 'Yes' : 'No' ?></td>
  <td class="r nowrap"><a href="<?= e(aurl('page_edit', ['id' => $p['id']])) ?>">Edit</a> · <a href="<?= e(url($p['slug'])) ?>" target="_blank">View</a>
  <?php if (!$p['is_system']): ?><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"> · <button class="link-danger" data-confirm="Delete this page?">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table>
