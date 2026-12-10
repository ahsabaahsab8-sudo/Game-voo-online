<nav class="crumbs"><a href="<?= e(url('')) ?>">Home</a> &rsaquo; <span><?= e($p['title']) ?></span></nav>
<article class="article narrow">
  <h1 class="page-title"><?= e($p['title']) ?></h1>
  <?= ad('page_top') ?>
  <div class="prose"><?= fill_tokens($p['content']) ?></div>
  <?php if ($p['slug'] === 'contact-us'): ?>
    <?php if ($sent): ?><div class="notice ok">Thank you! Your message has been received. We will get back to you soon.</div>
    <?php else: ?>
      <?php if ($err): ?><div class="notice err"><?= e($err) ?></div><?php endif; ?>
      <form method="post" class="form box" action="<?= e(url('contact-us')) ?>">
        <?= csrf_field() ?>
        <label>Your name<input name="name" required maxlength="100"></label>
        <label>Email address<input type="email" name="email" required maxlength="150"></label>
        <label>Message<textarea name="message" rows="6" required maxlength="3000"></textarea></label>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <button class="btn-play" type="submit">Send message</button>
      </form>
    <?php endif; ?>
  <?php endif; ?>
  <?= ad('page_bottom') ?>
</article>
