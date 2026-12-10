<?php
$id = (int)($_GET['id'] ?? 0);
$p = $id ? row('SELECT * FROM pages WHERE id = ?', [$id]) : null;
if ($id && !$p) { flash('Page not found.', 'err'); redirect(aurl('pages')); }
$p = $p ?: ['title' => '', 'slug' => '', 'content' => '', 'footer' => 1, 'sort' => (int)val('SELECT COALESCE(MAX(sort),0)+1 FROM pages'), 'is_system' => 0];
$reserved = ['game', 'games', 'category', 'blog', 'search', 'admin', 'adminpannel', 'install', 'assets', 'uploads', 'includes', 'templates', 'data', 'sitemap', 'index'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title = trim(strip_tags($_POST['title'] ?? '')); $content = (string)($_POST['content'] ?? '');
    $slug = $p['is_system'] ? $p['slug'] : slugify(trim($_POST['slug'] ?? '') ?: $title);
    $p = array_merge($p, ['title' => $title, 'slug' => $slug, 'content' => $content, 'footer' => isset($_POST['footer']) ? 1 : 0, 'sort' => (int)($_POST['sort'] ?? 0)]);
    if ($title === '') { flash('Title is required.', 'err'); }
    elseif (in_array($slug, $reserved, true)) { flash('That URL is reserved. Choose another slug.', 'err'); }
    elseif (val('SELECT COUNT(*) FROM pages WHERE slug = ? AND id <> ?', [$slug, $id])) { flash('Another page already uses that URL.', 'err'); }
    else {
        if ($id) { q('UPDATE pages SET title=?, slug=?, content=?, footer=?, sort=? WHERE id=?', [$title, $slug, $content, $p['footer'], $p['sort'], $id]); }
        else { q('INSERT INTO pages (slug, title, content, footer, sort, is_system) VALUES (?,?,?,?,?,0)', [$slug, $title, $content, $p['footer'], $p['sort']]); }
        flash('Page saved.'); redirect(aurl('pages'));
    }
}
?>
<form method="post" class="panel form"><?= csrf_field() ?>
  <div class="cols"><label>Page title<input name="title" value="<?= e($p['title']) ?>" required></label>
  <label>URL <small><?= $p['is_system'] ? '(built-in page - fixed)' : '(e.g. faq → /faq)' ?></small><input name="slug" value="<?= e($p['slug']) ?>" <?= $p['is_system'] ? 'readonly' : '' ?> placeholder="auto"></label></div>
  <label>Content (HTML)<?= editor_toolbar('content') ?><textarea id="content" name="content" rows="22" class="mono"><?= e($p['content']) ?></textarea></label>
  <p class="muted small">Tokens: <code>{site_name}</code> <code>{site_url}</code> <code>{email}</code> <code>{year}</code> are replaced automatically.</p>
  <div class="cols"><label>Footer order<input type="number" name="sort" value="<?= (int)$p['sort'] ?>"></label><div class="checks"><label><input type="checkbox" name="footer" <?= $p['footer'] ? 'checked' : '' ?>> Show link in footer</label></div></div>
  <div class="actions"><button class="btn">Save page</button><a class="btn btn-sm btn-ghost" href="<?= e(aurl('pages')) ?>">Cancel</a><?php if ($id): ?><a class="btn btn-sm btn-ghost" target="_blank" href="<?= e(url($p['slug'])) ?>">View</a><?php endif; ?></div>
</form>
