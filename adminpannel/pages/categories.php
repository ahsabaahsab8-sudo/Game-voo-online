<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $name = trim(preg_replace('/\s+/', ' ', strip_tags($_POST['name'] ?? '')));
    if ($act === 'add' && $name !== '') {
        if (val('SELECT COUNT(*) FROM categories WHERE name = ?', [$name])) { flash('That category already exists.', 'err'); }
        else { q('INSERT INTO categories (name, slug, description) VALUES (?,?,?)', [$name, unique_slug('categories', $name), trim($_POST['description'] ?? '')]); flash('Category added.'); }
    } elseif ($act === 'save' && $id && $name !== '') {
        $slug = unique_slug('categories', trim($_POST['slug'] ?? '') ?: $name, $id);
        q('UPDATE categories SET name=?, slug=?, description=? WHERE id=?', [$name, $slug, trim($_POST['description'] ?? ''), $id]); flash('Category saved.');
    } elseif ($act === 'delete' && $id) {
        if (val('SELECT COUNT(*) FROM games WHERE category_id = ?', [$id])) { flash('Move or delete the games in this category first.', 'err'); }
        else { q('DELETE FROM categories WHERE id = ?', [$id]); flash('Category deleted.'); }
    }
    redirect(aurl('categories'));
}
$cats = rows('SELECT c.*, (SELECT COUNT(*) FROM games g WHERE g.category_id = c.id) n FROM categories c ORDER BY c.name');
?>
<form method="post" class="panel form inline-add"><?= csrf_field() ?><input type="hidden" name="act" value="add"><h3>Add category</h3>
  <div class="cols"><label>Name<input name="name" required maxlength="60"></label><label>Description <small>(optional, shown on the category page)</small><input name="description"></label></div><div class="actions"><button class="btn">Add category</button></div></form>
<p class="muted">Categories are also created automatically when you fetch games. URL: <code>/category/slug</code></p>
<div class="panel"><div class="crow chead"><span>Name</span><span>Slug</span><span>Description</span><span>Games</span><span></span></div>
<?php foreach ($cats as $c): ?><form method="post" class="crow"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
  <input name="name" value="<?= e($c['name']) ?>"><input name="slug" value="<?= e($c['slug']) ?>"><input name="description" value="<?= e($c['description']) ?>"><a href="<?= e(aurl('games', ['cat' => $c['id']])) ?>"><?= (int)$c['n'] ?></a>
  <span class="nowrap"><button class="btn btn-sm" name="act" value="save">Save</button> <button class="btn btn-sm btn-danger" name="act" value="delete" data-confirm="Delete this category?" <?= $c['n'] ? 'disabled title="Has games"' : '' ?>>Delete</button></span></form>
<?php endforeach; ?></div>
