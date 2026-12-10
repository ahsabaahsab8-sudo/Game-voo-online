<?php
define('IN_SUBDIR', true);
require dirname(__DIR__) . '/includes/bootstrap.php';
require ROOT . '/includes/fetcher.php';
@set_time_limit(120);
start_session();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

function aurl($p = 'dashboard', $params = []) { return url('adminpannel/') . '?' . http_build_query(array_merge(['p' => $p], $params)); }
function badge($on, $yes = 'Published', $no = 'Hidden') { return '<span class="badge ' . ($on ? 'b-ok' : 'b-off') . '">' . ($on ? $yes : $no) . '</span>'; }
function editor_toolbar($id) {
    return '<div class="toolbar" data-target="' . e($id) . '"><button type="button" data-tag="strong">B</button><button type="button" data-tag="em"><i>I</i></button>'
        . '<button type="button" data-tag="h2">H2</button><button type="button" data-tag="h3">H3</button><button type="button" data-tag="p">¶</button>'
        . '<button type="button" data-tag="ul">• List</button><button type="button" data-tag="quote">Quote</button><button type="button" data-tag="link">Link</button>'
        . '<button type="button" data-tag="img">Image</button><button type="button" data-preview>Preview</button></div>'
        . '<div class="preview prose" id="' . e($id) . '_prev" hidden></div>';
}

$site = setting('site_name', 'Gamevoo Online');
$fav = setting('favicon') ?: 'assets/img/favicon.svg';
$logo = setting('logo');
$accent = preg_match('/^#[0-9a-f]{6}$/i', setting('accent', '#2563eb')) ? setting('accent', '#2563eb') : '#2563eb';
$accent2 = preg_match('/^#[0-9a-f]{6}$/i', setting('accent2', '#0ea5e9')) ? setting('accent2', '#0ea5e9') : '#0ea5e9';
$themeVars = '<style>:root{--a:' . e($accent) . ';--a2:' . e($accent2) . '}</style>';

/* ---------- logout ---------- */
if (($_GET['p'] ?? '') === 'logout') { $_SESSION = []; session_destroy(); redirect(url('adminpannel/')); }

/* ---------- secret access gate ---------- */
define('ADMIN_SECRET_SHA256', '53a4d21305df2f42acf717df5aa5a2f51fe7105497db3a3dfcfda0067a5e13a8');
if (empty($_SESSION['admin_gate_ok'])) {
    $gerr = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['gate_form'] ?? '') === '1') {
        csrf_check();
        $locked = ($_SESSION['gate_fails'] ?? 0) >= 6 && time() - ($_SESSION['gate_fail_t'] ?? 0) < 600;
        if ($locked) { $gerr = 'Too many attempts. Please wait 10 minutes.'; }
        elseif (hash_equals(ADMIN_SECRET_SHA256, hash('sha256', (string)($_POST['secret_pass'] ?? '')))) {
            session_regenerate_id(true);
            $_SESSION['admin_gate_ok'] = true; $_SESSION['gate_fails'] = 0;
            redirect(url('adminpannel/'));
        } else {
            $_SESSION['gate_fails'] = ($_SESSION['gate_fails'] ?? 0) + 1; $_SESSION['gate_fail_t'] = time();
            sleep(1); $gerr = 'Invalid secret password.';
        }
    }
    ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Restricted Access - <?= e($site) ?></title>
    <link rel="icon" href="<?= e(asset($fav)) ?>">
    <?= $themeVars ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>?v=<?= APP_VERSION ?>"></head><body class="login-body">
    <form method="post" class="login-box"><img src="<?= e(asset($logo ?: $fav)) ?>" width="56" height="56" style="object-fit:contain;margin:0 auto;border-radius:12px" alt=""><h1>Restricted Access</h1><p class="muted">Enter secret password to continue</p>
    <?php if ($gerr): ?><div class="flash err"><?= e($gerr) ?></div><?php endif; ?>
    <?= csrf_field() ?><input type="hidden" name="gate_form" value="1"><label>Secret password<input type="password" name="secret_pass" autofocus required autocomplete="off"></label>
    <button class="btn" type="submit">Unlock</button><p class="small"><a href="<?= e(url('')) ?>">&larr; Back to site</a></p></form></body></html><?php
    exit;
}

/* ---------- login ---------- */
if (empty($_SESSION['admin_id'])) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $locked = ($_SESSION['fails'] ?? 0) >= 6 && time() - ($_SESSION['fail_t'] ?? 0) < 600;
        if ($locked) { $err = 'Too many attempts. Please wait 10 minutes.'; }
        else {
            $a = row('SELECT * FROM admins WHERE username = ?', [trim($_POST['username'] ?? '')]);
            if ($a && password_verify((string)($_POST['password'] ?? ''), $a['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$a['id']; $_SESSION['admin_name'] = $a['username']; $_SESSION['fails'] = 0;
                redirect(aurl('dashboard'));
            }
            $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1; $_SESSION['fail_t'] = time();
            sleep(1); $err = 'Wrong username or password.';
        }
    }
    ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Admin Login - <?= e($site) ?></title>
    <link rel="icon" href="<?= e(asset($fav)) ?>">
    <?= $themeVars ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>?v=<?= APP_VERSION ?>"></head><body class="login-body">
    <form method="post" class="login-box"><img src="<?= e(asset($logo ?: $fav)) ?>" width="56" height="56" style="object-fit:contain;margin:0 auto;border-radius:12px" alt=""><h1>Admin Login</h1><p class="muted"><?= e($site) ?></p>
    <?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
    <?= csrf_field() ?><label>Username<input name="username" autofocus required autocomplete="username"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn" type="submit">Sign in</button><p class="small"><a href="<?= e(url('')) ?>">&larr; Back to site</a></p></form></body></html><?php
    exit;
}

/* ---------- global admin actions ---------- */
if (($_GET['do'] ?? '') === 'rm_install' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $dir = ROOT . '/install'; $ok = true;
    if (is_dir($dir)) { foreach (glob($dir . '/*') ?: [] as $f) { $ok = @unlink($f) && $ok; } $ok = @rmdir($dir) && $ok; }
    flash($ok ? 'Install folder deleted.' : 'Could not delete automatically - please delete the "install" folder via FTP / File Manager.', $ok ? 'ok' : 'err');
    redirect(aurl('dashboard'));
}

$allowed = ['dashboard', 'games', 'game_edit', 'categories', 'fetch', 'posts', 'post_edit', 'pages', 'page_edit', 'messages', 'settings', 'code', 'tools'];
$__page = preg_replace('/[^a-z_]/', '', $_GET['p'] ?? 'dashboard');
if (!in_array($__page, $allowed, true)) { $__page = 'dashboard'; }
$__title = ucfirst($__page);
ob_start();
include __DIR__ . '/pages/' . $__page . '.php';
$body = ob_get_clean();
$unread = (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0');
$nav = [
    'dashboard' => ['Dashboard', '📊'], 'games' => ['Games', '🎮'], 'fetch' => ['Fetch Games', '⬇️'], 'categories' => ['Categories', '🗂️'],
    'posts' => ['Blog Articles', '📝'], 'pages' => ['Pages', '📄'], 'messages' => ['Messages', '✉️'], 'code' => ['Ads (Adsterra & AdSense)', '💰'],
    'settings' => ['Settings', '⚙️'], 'tools' => ['Tools & Sitemap', '🧰'],
];
$activeMap = ['game_edit' => 'games', 'post_edit' => 'posts', 'page_edit' => 'pages'];
$active = $activeMap[$__page] ?? $__page;
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= e($__title) ?> - <?= e($site) ?> Admin</title><link rel="icon" href="<?= e(asset($fav)) ?>">
<?= $themeVars ?>
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>?v=<?= APP_VERSION ?>"></head>
<body>
<aside class="side" id="side">
  <a class="logo" href="<?= e(aurl('dashboard')) ?>"><img src="<?= e(asset($fav)) ?>" width="30" height="30" style="object-fit:contain;border-radius:8px" alt=""> <span><?= e($site) ?></span></a>
  <nav><?php foreach ($nav as $k => $n): ?><a class="<?= $active === $k ? 'on' : '' ?>" href="<?= e(aurl($k)) ?>"><span><?= $n[1] ?></span> <?= e($n[0]) ?><?= ($k === 'messages' && $unread) ? ' <b class="pill">' . $unread . '</b>' : '' ?></a><?php endforeach; ?></nav>
  <div class="side-foot"><a href="<?= e(url('')) ?>" target="_blank" rel="noopener">🌐 View site</a><a class="dev-side" href="<?= e(DEV_URL) ?>" target="_blank" rel="noopener">▶ Developed by <?= e(DEV_NAME) ?></a><a href="<?= e(aurl('logout')) ?>">🚪 Logout (<?= e($_SESSION['admin_name']) ?>)</a></div>
</aside>
<div class="content">
  <header class="top"><button class="burger" id="burger" type="button" aria-label="Menu">☰</button><h1><?= e($__title === "Fetch" ? "Fetch Games" : ($__title === "Code" ? "Advertisements (Adsterra & AdSense)" : str_replace("_", " ", $__title))) ?></h1>
    <a class="btn btn-sm" href="<?= e(aurl('fetch')) ?>">⬇️ Fetch Games</a>
    <a class="btn btn-sm btn-dev" href="<?= e(DEV_URL) ?>" target="_blank" rel="noopener" title="YouTube channel">▶ Developed by <?= e(DEV_NAME) ?></a></header>
  <?php if (is_dir(ROOT . '/install')): ?><div class="flash warn">⚠️ Security: the <code>install</code> folder still exists.
    <form method="post" action="<?= e(url('adminpannel/') . '?do=rm_install') ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit">Delete it now</button></form></div><?php endif; ?>
  <?php foreach (flash() ?: [] as $f): ?><div class="flash <?= $f[0] === 'ok' ? 'ok' : 'err' ?>"><?= e($f[1]) ?></div><?php endforeach; ?>
  <main class="inner"><?= $body ?></main>
</div>
<script src="<?= e(url('assets/js/admin.js')) ?>?v=<?= APP_VERSION ?>"></script>
</body></html>
