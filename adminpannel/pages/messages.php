<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)($_POST['id'] ?? 0);
    if (($_POST['act'] ?? '') === 'delete') { q('DELETE FROM messages WHERE id = ?', [$id]); }
    if (($_POST['act'] ?? '') === 'read') { q('UPDATE messages SET is_read = 1 WHERE id = ?', [$id]); }
    redirect(aurl('messages'));
}
$list = rows('SELECT * FROM messages ORDER BY id DESC LIMIT 200');
?>
<?php if (!$list): ?><p class="muted">No messages yet. Messages sent from the Contact page appear here.</p><?php endif; ?>
<?php foreach ($list as $m): ?>
<div class="panel msg <?= $m['is_read'] ? '' : 'unread' ?>"><div class="bar-row"><div><b><?= e($m['name']) ?></b> &lt;<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>&gt; <small class="muted"><?= e($m['created_at']) ?></small></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><?php if (!$m['is_read']): ?><button class="btn btn-sm" name="act" value="read">Mark read</button> <?php endif; ?><button class="btn btn-sm btn-danger" name="act" value="delete" data-confirm="Delete this message?">Delete</button></form></div>
  <p><?= nl2br(e($m['message'])) ?></p></div>
<?php endforeach; ?>
