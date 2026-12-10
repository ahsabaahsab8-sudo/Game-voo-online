<?php
$perPage = 30;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ids = array_values(array_filter(array_map('intval', $_POST['ids'] ?? [])));
    $act = $_POST['bulk'] ?? '';
    if ($ids && $act) {
        $in = implode(',', $ids);
        if ($act === 'publish') { q("UPDATE games SET status = 1 WHERE id IN ($in)"); }
        elseif ($act === 'unpublish') { q("UPDATE games SET status = 0 WHERE id IN ($in)"); }
        elseif ($act === 'feature') { q("UPDATE games SET featured = 1 WHERE id IN ($in)"); }
        elseif ($act === 'unfeature') { q("UPDATE games SET featured = 0 WHERE id IN ($in)"); }
        elseif ($act === 'delete') { q("DELETE FROM games WHERE id IN ($in)"); }
        elseif ($act === 'move' && (int)($_POST['move_cat'] ?? 0) > 0) { q("UPDATE games SET category_id = ? WHERE id IN ($in)", [(int)$_POST['move_cat']]); }
        flash(count($ids) . ' game(s) updated.');
    } else { flash('Select some games first.', 'err'); }
    redirect($_SERVER['REQUEST_URI']);
}
$qs = trim($_GET['q'] ?? ''); $cat = (int)($_GET['cat'] ?? 0); $st = $_GET['st'] ?? '';
$where = ['1=1']; $par = [];
if ($qs !== '') { $where[] = 'g.title LIKE ?'; $par[] = '%' . $qs . '%'; }
if ($cat) { $where[] = 'g.category_id = ?'; $par[] = $cat; }
if ($st === '1' || $st === '0') { $where[] = 'g.status = ?'; $par[] = (int)$st; }
$W = implode(' AND ', $where);
$total = (int)val("SELECT COUNT(*) FROM games g WHERE $W", $par);
list($pg, $pages, $off) = paginate($total, $perPage, (int)($_GET['page'] ?? 1));
$list = rows("SELECT g.*, c.name cat FROM games g JOIN categories c ON c.id = g.category_id WHERE $W ORDER BY g.id DESC LIMIT $perPage OFFSET $off", $par);
$cats = rows('SELECT id, name FROM categories ORDER BY name');
$base = aurl('games', array_filter(['q' => $qs, 'cat' => $cat, 'st' => $st], function ($v) { return $v !== '' && $v !== 0; }));
?>
<div class="bar-row"><form class="filters" method="get"><input type="hidden" name="p" value="games">
  <input name="q" value="<?= e($qs) ?>" placeholder="Search title...">
  <select name="cat"><option value="0">All categories</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <select name="st"><option value="">Any status</option><option value="1" <?= $st === '1' ? 'selected' : '' ?>>Published</option><option value="0" <?= $st === '0' ? 'selected' : '' ?>>Hidden</option></select>
  <button class="btn btn-sm">Filter</button></form>
  <a class="btn" href="<?= e(aurl('game_edit')) ?>">+ Add game</a></div>
<p class="muted"><?= number_format($total) ?> game(s)</p>
<form method="post"><?= csrf_field() ?>
<div class="bulk"><select name="bulk"><option value="">Bulk action...</option><option value="publish">Publish</option><option value="unpublish">Unpublish</option><option value="feature">Mark featured</option><option value="unfeature">Remove featured</option><option value="move">Move to category</option><option value="delete">Delete</option></select>
  <select name="move_cat"><option value="0">(category for "Move")</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <button class="btn btn-sm" data-confirm-if="delete">Apply</button></div>
<table class="tbl full"><thead><tr><th width="30"><input type="checkbox" data-all></th><th></th><th>Title</th><th>Category</th><th>Plays</th><th>Status</th><th>Added</th><th></th></tr></thead><tbody>
<?php foreach ($list as $g): ?><tr>
  <td><input type="checkbox" name="ids[]" value="<?= $g['id'] ?>"></td><td width="56"><img class="th" loading="lazy" src="<?= e(asset($g['thumb'])) ?>" alt=""></td>
  <td><a href="<?= e(aurl('game_edit', ['id' => $g['id']])) ?>"><b><?= e($g['title']) ?></b></a><?= $g['featured'] ? ' <span class="badge b-star">★ featured</span>' : '' ?></td>
  <td><?= e($g['cat']) ?></td><td><?= number_format($g['plays']) ?></td><td><?= badge($g['status']) ?></td><td class="muted small"><?= e(fmt_date($g['created_at'])) ?></td>
  <td class="r"><a href="<?= e(aurl('game_edit', ['id' => $g['id']])) ?>">Edit</a> · <a href="<?= e(url('game/' . $g['slug'])) ?>" target="_blank">View</a></td></tr>
<?php endforeach; if (!$list): ?><tr><td colspan="8" class="muted">No games found.</td></tr><?php endif; ?></tbody></table></form>
<?= pagination($pg, $pages, $base) ?>
