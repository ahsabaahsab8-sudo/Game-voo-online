<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['form'] ?? '') === 'account') {
        $a = row('SELECT * FROM admins WHERE id = ?', [$_SESSION['admin_id']]);
        $new = (string)($_POST['new_pass'] ?? ''); $user = trim($_POST['username'] ?? '');
        if (!$a || !password_verify((string)($_POST['cur_pass'] ?? ''), $a['password_hash'])) { flash('Current password is wrong.', 'err'); }
        elseif (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $user)) { flash('Username must be 3-40 characters (letters, numbers, . _ -).', 'err'); }
        elseif ($new !== '' && (strlen($new) < 8 || $new !== (string)($_POST['new_pass2'] ?? ''))) { flash('New password must be 8+ characters and match the repeat field.', 'err'); }
        else {
            q('UPDATE admins SET username = ?, password_hash = ? WHERE id = ?', [$user, $new !== '' ? password_hash($new, PASSWORD_DEFAULT) : $a['password_hash'], $a['id']]);
            $_SESSION['admin_name'] = $user; flash('Account updated.');
        }
        redirect(aurl('settings'));
    }
    $text = ['site_name', 'tagline', 'contact_email', 'meta_title', 'meta_description', 'meta_keywords', 'footer_text', 'home_about', 'gm_publisher', 'gp_sid'];
    foreach ($text as $k) { set_setting($k, trim((string)($_POST[$k] ?? ''))); }
    if (trim($_POST['site_name'] ?? '') === '') { set_setting('site_name', 'Gamevoo Online'); }

    $acc = trim($_POST['accent'] ?? ''); if (preg_match('/^#[0-9a-f]{6}$/i', $acc)) { set_setting('accent', $acc); }
    $acc2 = trim($_POST['accent2'] ?? ''); if (preg_match('/^#[0-9a-f]{6}$/i', $acc2)) { set_setting('accent2', $acc2); }
    set_setting('default_theme', ($_POST['default_theme'] ?? 'light') === 'dark' ? 'dark' : 'light');
    set_setting('theme_toggle', isset($_POST['theme_toggle']) ? '1' : '0');

    set_setting('per_page', (string)max(8, min(60, (int)($_POST['per_page'] ?? 24))));
    set_setting('blog_per_page', (string)max(4, min(30, (int)($_POST['blog_per_page'] ?? 10))));
    set_setting('home_posts', (string)max(0, min(20, (int)($_POST['home_posts'] ?? 6))));

    foreach ([['logo', 'logo_url', 'logo_file', 'remove_logo'], ['favicon', 'favicon_url', 'favicon_file', 'remove_favicon']] as $m) {
        $val = trim((string)($_POST[$m[1]] ?? ''));
        if ($val !== '' && !preg_match('~^(https?://|[a-z0-9_./-]+$)~i', $val)) { $val = setting($m[0]); }
        if (isset($_POST[$m[3]])) { $val = ''; }
        if ($up = save_upload($m[2], $m[0])) { $val = $up; }
        set_setting($m[0], $val);
    }

    flash('Settings saved.'); redirect(aurl('settings'));
}
$logo = setting('logo'); $fav = setting('favicon');
$acc = setting('accent', '#2563eb'); $acc2 = setting('accent2', '#0ea5e9');
$defTheme = setting('default_theme', 'light'); $tog = setting('theme_toggle', '1') !== '0';
$presets = [
    ['Sapphire Clean', '#2563eb', '#0ea5e9'],
    ['Emerald Mint', '#0d9488', '#14b8a6'],
    ['Indigo Studio', '#4f46e5', '#06b6d4'],
    ['Warm Amber', '#d97706', '#f59e0b'],
    ['Rose Editorial', '#e11d48', '#fb7185'],
];
?>
<form method="post" enctype="multipart/form-data" class="panel form"><?= csrf_field() ?>
  <h3>General</h3>
  <div class="cols"><label>Website name<input name="site_name" value="<?= e(setting('site_name', 'Gamevoo Online')) ?>" required></label><label>Tagline<input name="tagline" value="<?= e(setting('tagline')) ?>"></label></div>
  <label>Contact email <small>(shown on About / Privacy pages; contact-form messages are also emailed here)</small><input type="email" name="contact_email" value="<?= e(setting('contact_email')) ?>"></label>

  <h3>Logo &amp; Favicon</h3>
  <div class="cols">
    <div>
      <label>Logo URL or path <small>(optional; leave empty to show Favicon + Website Name)</small><input name="logo_url" value="<?= e($logo) ?>" placeholder="uploads/logo.png or https://..."></label>
      <label>Upload Logo <small>(PNG/JPG/WEBP, ~200x60 works well)</small><input type="file" name="logo_file" accept="image/*"></label>
      <?php if ($logo): ?><div class="prevbox"><img src="<?= e(asset($logo)) ?>" alt=""> <label class="chk"><input type="checkbox" name="remove_logo"> Remove logo</label></div><?php endif; ?>
    </div>
    <div>
      <label>Favicon URL or path <small>(optional; default icon used if empty)</small><input name="favicon_url" value="<?= e($fav) ?>" placeholder="uploads/favicon.png or https://..."></label>
      <label>Upload Favicon <small>(square PNG/ICO, 64x64)</small><input type="file" name="favicon_file" accept="image/*,.ico"></label>
      <?php if ($fav): ?><div class="prevbox"><img src="<?= e(asset($fav)) ?>" alt="" height="32"> <label class="chk"><input type="checkbox" name="remove_favicon"> Remove favicon</label></div><?php endif; ?>
    </div>
  </div>

  <h3>Theme &amp; Colors</h3>
  <div>
    <span class="small muted" style="display:block;margin-bottom:8px">Quick lightweight &amp; premium presets (click to apply):</span>
    <div class="presets">
      <?php foreach ($presets as $pr): ?>
      <button type="button" class="preset-btn" data-p1="<?= e($pr[1]) ?>" data-p2="<?= e($pr[2]) ?>">
        <span class="swatch" style="background:linear-gradient(135deg,<?= e($pr[1]) ?>,<?= e($pr[2]) ?>)"></span>
        <?= e($pr[0]) ?>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="cols">
    <label>Primary theme color<input type="color" name="accent" id="accentInput" value="<?= e($acc) ?>" class="color"></label>
    <label>Secondary accent color<input type="color" name="accent2" id="accent2Input" value="<?= e($acc2) ?>" class="color"></label>
  </div>
  <div class="cols">
    <label>Default site mode
      <select name="default_theme">
        <option value="light" <?= $defTheme === 'light' ? 'selected' : '' ?>>Light (Lightweight &amp; Clean)</option>
        <option value="dark" <?= $defTheme === 'dark' ? 'selected' : '' ?>>Dark</option>
      </select>
    </label>
    <div class="checks" style="padding-top:20px"><label><input type="checkbox" name="theme_toggle" <?= $tog ? 'checked' : '' ?>> Show Light/Dark toggle button in header</label></div>
  </div>

  <h3>Layout &amp; Counts</h3>
  <div class="cols3">
    <label>Games per page<input type="number" min="8" max="60" name="per_page" value="<?= e(setting('per_page', 24)) ?>"></label>
    <label>Blog articles per page<input type="number" min="4" max="30" name="blog_per_page" value="<?= e(setting('blog_per_page', 10)) ?>"></label>
    <label>Blog articles on home page<input type="number" min="0" max="20" name="home_posts" value="<?= e(setting('home_posts', 6)) ?>"></label>
  </div>

  <h3>SEO</h3>
  <label>Home page title<input name="meta_title" value="<?= e(setting('meta_title')) ?>" maxlength="70"></label>
  <label>Meta description<textarea name="meta_description" rows="2" maxlength="200"><?= e(setting('meta_description')) ?></textarea></label>
  <label>Meta keywords<input name="meta_keywords" value="<?= e(setting('meta_keywords')) ?>"></label>
  <label>Home page "About" block (HTML) <small>- text at the bottom of the home page, good for SEO</small><textarea name="home_about" rows="6" class="mono"><?= e(setting('home_about')) ?></textarea></label>
  <label>Footer note (HTML, optional)<textarea name="footer_text" rows="2" class="mono"><?= e(setting('footer_text')) ?></textarea></label>

  <h3>Game partners <small class="muted">(your own IDs so game ad revenue goes to you)</small></h3>
  <div class="cols"><label>GameMonetize Publisher ID<input name="gm_publisher" value="<?= e(setting('gm_publisher')) ?>" placeholder="optional"></label><label>GamePix SID<input name="gp_sid" value="<?= e(setting('gp_sid')) ?>" placeholder="needed to fetch GamePix games"></label></div>
  <div class="actions"><button class="btn">Save settings</button></div>
</form>
<form method="post" class="panel form"><?= csrf_field() ?><input type="hidden" name="form" value="account"><h3>Admin account</h3>
  <div class="cols"><label>Username<input name="username" value="<?= e($_SESSION['admin_name']) ?>" required></label><label>Current password<input type="password" name="cur_pass" required autocomplete="current-password"></label></div>
  <div class="cols"><label>New password <small>(leave empty to keep)</small><input type="password" name="new_pass" autocomplete="new-password"></label><label>Repeat new password<input type="password" name="new_pass2" autocomplete="new-password"></label></div>
  <div class="actions"><button class="btn">Update account</button></div></form>
<script>
document.querySelectorAll('.preset-btn').forEach(function(b){
  b.addEventListener('click',function(){
    var c1=document.getElementById('accentInput'), c2=document.getElementById('accent2Input');
    if(c1) c1.value=b.getAttribute('data-p1');
    if(c2) c2.value=b.getAttribute('data-p2');
  });
});
</script>
