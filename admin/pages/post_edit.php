<?php
$id = (int)($_GET['id'] ?? 0);
$p = $id ? row('SELECT * FROM posts WHERE id = ?', [$id]) : null;
if ($id && !$p) { flash('Article not found.', 'err'); redirect(aurl('posts')); }
$p = $p ?: ['title' => '', 'slug' => '', 'excerpt' => '', 'content' => '', 'image' => '', 'status' => 1, 'created_at' => date('Y-m-d H:i:s')];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title = trim(strip_tags($_POST['title'] ?? ''));
    $img = trim($_POST['image'] ?? ''); if ($up = save_upload('image_file', 'post')) { $img = $up; }
    $content = (string)($_POST['content'] ?? '');
    $p = array_merge($p, ['title' => $title, 'slug' => trim($_POST['slug'] ?? ''), 'excerpt' => trim($_POST['excerpt'] ?? ''), 'content' => $content, 'image' => $img, 'status' => isset($_POST['status']) ? 1 : 0]);
    if ($title === '' || trim(strip_tags($content)) === '') { flash('Title and content are required.', 'err'); }
    else {
        $slug = unique_slug('posts', $p['slug'] !== '' ? $p['slug'] : $title, $id);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}/', $_POST['created_at'] ?? '') ? date('Y-m-d H:i:s', strtotime($_POST['created_at'])) : date('Y-m-d H:i:s');
        if ($id) { q('UPDATE posts SET title=?, slug=?, excerpt=?, content=?, image=?, status=?, created_at=? WHERE id=?', [$title, $slug, $p['excerpt'], $content, $img, $p['status'], $date, $id]); }
        else { q('INSERT INTO posts (title, slug, excerpt, content, image, status, created_at) VALUES (?,?,?,?,?,?,?)', [$title, $slug, $p['excerpt'], $content, $img, $p['status'], $date]); }
        flash('Article saved.'); redirect(aurl('posts'));
    }
}
?>
<form method="post" enctype="multipart/form-data" class="panel form"><?= csrf_field() ?>
  <div class="cols"><label>Title<input name="title" value="<?= e($p['title']) ?>" required maxlength="200"></label>
  <label>URL slug <small>(/blog/<b>slug</b> - empty = automatic)</small><input name="slug" value="<?= e($p['slug']) ?>" placeholder="auto"></label></div>
  <label>Short summary <small>(shown on cards and in search results)</small><textarea name="excerpt" rows="2" maxlength="400"><?= e($p['excerpt']) ?></textarea></label>
  <div class="cols"><label>Featured image URL<input name="image" value="<?= e($p['image']) ?>" placeholder="https://... or leave empty"></label><label>...or upload image<input type="file" name="image_file" accept="image/*"></label></div>
  <label>Article content (HTML)<?= editor_toolbar('content') ?><textarea id="content" name="content" rows="18" class="mono"><?= e($p['content']) ?></textarea></label>
  <p class="muted small">Tip: you can use <code>{site_url}</code> and <code>{site_name}</code> inside links and text. Use the toolbar for headings, links and images.</p>
  <div class="cols"><label>Publish date<input type="datetime-local" name="created_at" value="<?= e(date('Y-m-d\TH:i', strtotime($p['created_at']))) ?>"></label><div class="checks"><label><input type="checkbox" name="status" <?= $p['status'] ? 'checked' : '' ?>> Published (uncheck to save as draft)</label></div></div>
  <?php if ($p['image']): ?><img class="th-big" src="<?= e(asset($p['image'])) ?>" alt=""><?php endif; ?>
  <div class="actions"><button class="btn">Save article</button><a class="btn btn-sm btn-ghost" href="<?= e(aurl('posts')) ?>">Cancel</a><?php if ($id): ?><a class="btn btn-sm btn-ghost" target="_blank" href="<?= e(url('blog/' . $p['slug'])) ?>">View</a><?php endif; ?></div>
</form>
