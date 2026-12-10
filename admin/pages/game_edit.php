<?php
$id = (int)($_GET['id'] ?? 0);
$g = $id ? row('SELECT * FROM games WHERE id = ?', [$id]) : null;
if ($id && !$g) { flash('Game not found.', 'err'); redirect(aurl('games')); }
$g = $g ?: ['title' => '', 'slug' => '', 'description' => '', 'thumb' => '', 'banner' => '', 'url' => '', 'category_id' => 0, 'featured' => 0, 'status' => 1];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete']) && $id) { q('DELETE FROM games WHERE id = ?', [$id]); flash('Game deleted.'); redirect(aurl('games')); }
    $title = clean_text($_POST['title'] ?? '', 120); $u = trim($_POST['url'] ?? '');
    $thumb = trim($_POST['thumb'] ?? ''); if ($up = save_upload('thumb_file', 'game')) { $thumb = $up; }
    $banner = trim($_POST['banner'] ?? ''); if ($up = save_upload('banner_file', 'banner')) { $banner = $up; }
    $cid = (int)($_POST['category_id'] ?? 0);
    if (trim($_POST['new_category'] ?? '') !== '') { $cid = get_or_create_category($_POST['new_category']); }
    $err = '';
    if ($title === '') { $err = 'Title is required.'; }
    elseif (!preg_match('~^https?://~i', $u)) { $err = 'Game URL must start with http:// or https://'; }
    elseif ($thumb === '') { $err = 'Please provide a thumbnail image (URL or upload).'; }
    elseif (!$cid) { $err = 'Choose or create a category.'; }
    elseif (($dup = val('SELECT id FROM games WHERE url_hash = ? AND id <> ?', [md5(norm_url($u)), $id]))) { $err = 'Another game already uses this URL.'; }
    if ($err) { flash($err, 'err'); $g = array_merge($g, ['title' => $title, 'url' => $u, 'thumb' => $thumb, 'banner' => $banner, 'description' => $_POST['description'] ?? '', 'category_id' => $cid]); }
    else {
        $slug = trim($_POST['slug'] ?? '') !== '' ? slugify($_POST['slug']) : slugify($title);
        $slug = unique_slug('games', $slug, $id);
        $desc = trim(strip_tags($_POST['description'] ?? ''));
        $f = isset($_POST['featured']) ? 1 : 0; $s = isset($_POST['status']) ? 1 : 0;
        if ($id) { q('UPDATE games SET title=?, slug=?, description=?, thumb=?, banner=?, url=?, url_hash=?, category_id=?, featured=?, status=? WHERE id=?', [$title, $slug, $desc, $thumb, $banner, $u, md5(norm_url($u)), $cid, $f, $s, $id]); }
        else { q('INSERT INTO games (title, slug, description, thumb, banner, url, url_hash, category_id, featured, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())', [$title, $slug, $desc, $thumb, $banner, $u, md5(norm_url($u)), $cid, $f, $s]); }
        flash('Game saved.'); redirect(aurl('games'));
    }
}
$cats = rows('SELECT id, name FROM categories ORDER BY name');
?>
<form method="post" enctype="multipart/form-data" class="panel form"><?= csrf_field() ?>
  <div class="cols">
    <label>Game name<input name="title" value="<?= e($g['title']) ?>" required maxlength="120"></label>
    <label>URL slug <small>(leave empty for automatic: /game/<b>slug</b>)</small><input name="slug" value="<?= e($g['slug']) ?>" placeholder="auto"></label>
  </div>
  <label>Game URL <small>(the embed / iframe link)</small><input name="url" value="<?= e($g['url']) ?>" placeholder="https://html5.gamemonetize.com/..." required></label>
  <label>Description<textarea name="description" rows="7"><?= e($g['description']) ?></textarea></label>
  <div class="cols">
    <label>Thumbnail image URL<input name="thumb" value="<?= e($g['thumb']) ?>" placeholder="https://..."></label>
    <label>...or upload thumbnail<input type="file" name="thumb_file" accept="image/*"></label>
  </div>
  <div class="cols">
    <label>Banner image URL <small>(optional, shown behind the play button)</small><input name="banner" value="<?= e($g['banner']) ?>"></label>
    <label>...or upload banner<input type="file" name="banner_file" accept="image/*"></label>
  </div>
  <div class="cols">
    <label>Category<select name="category_id"><option value="0">- choose -</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $g['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
    <label>...or create a new category<input name="new_category" placeholder="e.g. Memory"></label>
  </div>
  <div class="checks"><label><input type="checkbox" name="status" <?= $g['status'] ? 'checked' : '' ?>> Published</label><label><input type="checkbox" name="featured" <?= $g['featured'] ? 'checked' : '' ?>> Featured on home page</label></div>
  <?php if ($g['thumb']): ?><img class="th-big" src="<?= e(asset($g['thumb'])) ?>" alt=""><?php endif; ?>
  <div class="actions"><button class="btn">Save game</button><a class="btn btn-sm btn-ghost" href="<?= e(aurl('games')) ?>">Cancel</a>
    <?php if ($id): ?><a class="btn btn-sm btn-ghost" target="_blank" href="<?= e(url('game/' . $g['slug'])) ?>">View</a><button class="btn btn-sm btn-danger" name="delete" value="1" data-confirm="Delete this game permanently?">Delete</button><?php endif; ?></div>
</form>
