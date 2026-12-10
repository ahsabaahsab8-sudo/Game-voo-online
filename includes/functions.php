<?php
/* ---------- developer credit ---------- */
define('DEV_NAME', 'EarnTimes InfoTech');
define('DEV_URL', 'https://www.youtube.com/@earntimesinfotech');

/* ---------- basics ---------- */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function is_https() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}
function site_origin() {
    $h = preg_replace('/[^a-z0-9\.\-:\[\]]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return (is_https() ? 'https' : 'http') . '://' . $h;
}
function url($p = '') { return BASE_PATH . '/' . ltrim($p, '/'); }
function abs_url($p = '') { return site_origin() . url($p); }
function asset($p) { return preg_match('~^(https?:)?//~i', (string)$p) ? $p : url($p); }
function redirect($to, $code = 302) { header('Location: ' . $to, true, $code); exit; }
function start_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('arcsid');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
        session_start();
    }
}
function csrf() { start_session(); if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); } return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="_csrf" value="' . e(csrf()) . '">'; }
function csrf_check() {
    start_session();
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        die('Security token expired. Please go back, refresh the page and try again.');
    }
}
function flash($msg = null, $type = 'ok') {
    start_session();
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}

/* ---------- database ---------- */
function db() {
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function q($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows($sql, $p = []) { return q($sql, $p)->fetchAll(); }
function row($sql, $p = []) { $r = q($sql, $p)->fetch(); return $r ?: null; }
function val($sql, $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

/* ---------- settings ---------- */
function settings_all($reload = false) {
    static $c;
    if ($c === null || $reload) {
        $c = [];
        try { foreach (rows('SELECT k, v FROM settings') as $r) { $c[$r['k']] = $r['v']; } } catch (Throwable $e) {}
    }
    return $c;
}
function setting($k, $d = '') { $a = settings_all(); return (isset($a[$k]) && $a[$k] !== '') ? $a[$k] : $d; }
function set_setting($k, $v) {
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, (string)$v]);
    settings_all(true);
}

/* ---------- text helpers ---------- */
function slugify($s) {
    $s = trim((string)$s);
    if (function_exists('iconv')) { $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s); if ($t) { $s = $t; } }
    $s = strtolower($s);
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return $s !== '' ? substr($s, 0, 80) : 'item';
}
function unique_slug($table, $base, $exceptId = 0) {
    $base = slugify($base); $slug = $base; $i = 2;
    while (val("SELECT COUNT(*) FROM `$table` WHERE slug = ? AND id <> ?", [$slug, (int)$exceptId])) { $slug = $base . '-' . $i++; }
    return $slug;
}
function clean_text($s, $max = 2000) {
    $s = html_entity_decode((string)$s, ENT_QUOTES, 'UTF-8');
    $s = trim(preg_replace('/[ \t]+/', ' ', strip_tags($s)));
    if (mb_strlen($s) > $max) { $s = rtrim(mb_substr($s, 0, $max)) . '…'; }
    return $s;
}
function excerpt($s, $n = 150) {
    $s = trim(preg_replace('/\s+/', ' ', strip_tags((string)$s)));
    return mb_strlen($s) > $n ? rtrim(mb_substr($s, 0, $n)) . '…' : $s;
}
function fill_tokens($html) {
    return strtr($html, [
        '{site_name}' => e(setting('site_name', 'Gamevoo Online')),
        '{site_url}' => e(abs_url('')),
        '{email}' => e(setting('contact_email', 'contact@example.com')),
        '{year}' => date('Y'),
    ]);
}
function fmt_date($d) { return date('M j, Y', strtotime($d)); }
function fmt_num($n) { $n = (int)$n; return $n >= 1000000 ? round($n / 1000000, 1) . 'M' : ($n >= 1000 ? round($n / 1000, 1) . 'K' : (string)$n); }

/* ---------- games / categories ---------- */
function norm_url($u) { return strtolower(rtrim(preg_replace('/[?#].*$/', '', trim($u)), '/')); }
function frame_src($g) {
    $u = $g['url'];
    $pub = trim(setting('gm_publisher'));
    if ($pub !== '' && stripos($u, 'gamemonetize.com') !== false && stripos($u, 'publisherid=') === false) {
        $u .= (strpos($u, '?') === false ? '?' : '&') . 'publisherid=' . rawurlencode($pub);
    }
    $sid = trim(setting('gp_sid'));
    if ($sid !== '' && stripos($u, 'gamepix.com') !== false) {
        $u = preg_match('/[?&]sid=/', $u) ? preg_replace('/([?&]sid=)[^&]*/', '${1}' . rawurlencode($sid), $u) : $u . (strpos($u, '?') === false ? '?' : '&') . 'sid=' . rawurlencode($sid);
    }
    return $u;
}
function game_link($g) { return url('game/' . $g['slug']); }
function cat_link($c) { return url('category/' . $c['slug']); }
function get_or_create_category($name) {
    $name = trim(preg_replace('/\s+/', ' ', strip_tags((string)$name)));
    if ($name === '') { $name = 'Arcade'; }
    $name = mb_substr($name, 0, 60);
    $id = val('SELECT id FROM categories WHERE name = ?', [$name]);
    if ($id) { return (int)$id; }
    q('INSERT INTO categories (name, slug) VALUES (?, ?)', [$name, unique_slug('categories', $name)]);
    return (int)db()->lastInsertId();
}
function game_exists($url) { return (bool)val('SELECT COUNT(*) FROM games WHERE url_hash = ?', [md5(norm_url($url))]); }
/** $g: t (title), d, i (thumb), b (banner), u (url), c (category name) */
function add_game($g, $status = 1, $createdAt = null) {
    $t = clean_text($g['t'] ?? '', 120); $u = trim($g['u'] ?? ''); $i = trim($g['i'] ?? '');
    if ($t === '' || !preg_match('~^https?://~i', $u) || $i === '') { return false; }
    $hash = md5(norm_url($u));
    if (val('SELECT COUNT(*) FROM games WHERE url_hash = ?', [$hash])) { return false; }
    $cid = get_or_create_category($g['c'] ?? 'Arcade');
    q('INSERT INTO games (title, slug, description, thumb, banner, url, url_hash, category_id, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)', [
        $t, unique_slug('games', $t), clean_text($g['d'] ?? '', 4000), $i, trim($g['b'] ?? ''), $u, $hash, $cid, (int)$status,
        $createdAt ?: date('Y-m-d H:i:s'),
    ]);
    return (int)db()->lastInsertId();
}
function nav_categories() {
    static $c;
    if ($c === null) {
        $c = rows('SELECT c.*, COUNT(g.id) n FROM categories c JOIN games g ON g.category_id = c.id AND g.status = 1 GROUP BY c.id ORDER BY c.name');
    }
    return $c;
}
function game_card($g) {
    $img = e(asset($g['thumb']));
    return '<a class="card" href="' . e(game_link($g)) . '"><span class="card-img"><img loading="lazy" decoding="async" width="512" height="384" src="' . $img . '" alt="' . e($g['title']) . '"></span>'
        . '<span class="card-title">' . e($g['title']) . '</span></a>';
}
function game_grid($games, $cls = '') {
    $h = '<div class="grid ' . $cls . '">';
    foreach ($games as $g) { $h .= game_card($g); }
    return $h . '</div>';
}

/* ---------- ads & head/body code ---------- */
function adsense_client_id() {
    $raw = preg_replace('/\s+/', '', trim(setting('adsense_pub_id')));
    if ($raw === '') { return ''; }
    if (stripos($raw, 'ca-pub-') === 0) { return 'ca-pub-' . preg_replace('/\D+/', '', substr($raw, 7)); }
    if (stripos($raw, 'pub-') === 0) { return 'ca-' . 'pub-' . preg_replace('/\D+/', '', substr($raw, 4)); }
    $digits = preg_replace('/\D+/', '', $raw);
    return $digits !== '' ? 'ca-pub-' . $digits : '';
}
function is_game_page($set = null) {
    static $flag = false;
    if ($set !== null) { $flag = (bool)$set; }
    return $flag;
}
function suppress_game_ads() {
    return is_game_page() && setting('no_ads_on_game', '0') === '1';
}
function ad($slot) {
    if (setting('ads_enabled', '0') !== '1' || suppress_game_ads()) { return ''; }
    $mode = setting('ad_mode', 'adsterra_first');
    $asOn = setting('adsterra_enabled', '0') === '1' && $mode !== 'adsense_only';
    $gaOn = setting('adsense_enabled', '0') === '1' && $mode !== 'adsterra_only';
    $as = $asOn ? trim(setting('adsterra_' . $slot)) : '';
    if ($asOn && $as === '') {
        $isSide = in_array($slot, ['game_side', 'game_side_bottom'], true);
        $as = trim(setting($isSide ? 'adsterra_default_side' : 'adsterra_default_wide'));
    }
    $ga = $gaOn ? trim(setting('adsense_' . $slot)) : '';
    $custom = trim(setting('ad_' . $slot));
    $parts = [];
    if ($mode === 'adsterra_only') {
        if ($as !== '') { $parts[] = $as; }
    } elseif ($mode === 'adsense_only') {
        if ($ga !== '') { $parts[] = $ga; }
    } elseif ($mode === 'both_adsterra_first') {
        if ($as !== '') { $parts[] = $as; }
        if ($ga !== '') { $parts[] = $ga; }
    } elseif ($mode === 'both_adsense_first') {
        if ($ga !== '') { $parts[] = $ga; }
        if ($as !== '') { $parts[] = $as; }
    } elseif ($mode === 'adsense_first') {
        if ($ga !== '') { $parts[] = $ga; } elseif ($as !== '') { $parts[] = $as; }
    } else { // adsterra_first (default: 1st Adsterra, fallback to AdSense)
        if ($as !== '') { $parts[] = $as; } elseif ($ga !== '') { $parts[] = $ga; }
    }
    if ($custom !== '') { $parts[] = $custom; }
    $c = trim(implode("\n", $parts));
    if ($c === '') { return ''; }
    $lbl = setting('ad_show_label', '1') === '1' ? '<span class="gv-spot-lbl">Sponsored</span>' : '';
    return '<div class="gv-spot gv-spot-' . e($slot) . '">' . $lbl . $c . '</div>';
}
function head_code() {
    $f = ROOT . '/head.txt';
    $out = is_file($f) ? (string)file_get_contents($f) : '';
    if (setting('ads_enabled', '1') === '1' && !suppress_game_ads()) {
        $mode = setting('ad_mode', 'adsterra_first');
        if (setting('adsense_enabled', '1') === '1' && setting('adsense_auto_ads', '1') === '1' && $mode !== 'adsterra_only') {
            $cid = adsense_client_id();
            if ($cid !== '' && stripos($out, $cid) === false) {
                $out .= "\n" . '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . e($cid) . '" crossorigin="anonymous"></script>';
            }
        }
        if (setting('adsterra_enabled', '1') === '1' && $mode !== 'adsense_only' && setting('adsterra_popunder_pos', 'body') === 'head') {
            $pop = trim(setting('adsterra_popunder'));
            if ($pop !== '') { $out .= "\n" . $pop; }
        }
    }
    return $out;
}
function body_end_code() {
    $out = [];
    if (setting('ads_enabled', '0') === '1' && !suppress_game_ads()) {
        $mode = setting('ad_mode', 'adsterra_first');
        if (setting('adsterra_enabled', '0') === '1' && $mode !== 'adsense_only') {
            if (setting('adsterra_popunder_pos', 'body') !== 'head') {
                $pop = trim(setting('adsterra_popunder'));
                if ($pop !== '') { $out[] = $pop; }
            }
            $sb = trim(setting('adsterra_socialbar'));
            if ($sb !== '') { $out[] = $sb; }
            $slList = array_values(array_filter([
                trim(setting('adsterra_smartlink')),
                trim(setting('adsterra_smartlink_2')),
                trim(setting('adsterra_smartlink_3')),
            ], function ($u) { return $u !== '' && preg_match('~^https?://~i', $u); }));
            if ($slList) {
                $sec = max(5, min(600, (int)setting('adsterra_smartlink_interval', 30)));
                $out[] = '<script>(function(){var urls=' . json_encode($slList) . ',ms=' . ($sec * 1000) . ',k="gvo_sl_ts",ki="gvo_sl_i";function go(e){if(e&&e.target&&e.target.closest&&e.target.closest("input,textarea,select"))return;var now=Date.now(),last=0,idx=0;try{last=parseInt(sessionStorage.getItem(k)||"0",10)||0;idx=parseInt(sessionStorage.getItem(ki)||"0",10)||0}catch(_){}if(now-last>=ms){var u=urls[idx%urls.length];try{sessionStorage.setItem(k,String(now));sessionStorage.setItem(ki,String(idx+1))}catch(_){}window.open(u,"_blank","noopener,noreferrer")}}document.addEventListener("click",go,true);})();</script>';
            }
            $sticky = trim(setting('adsterra_sticky_bottom'));
            if ($sticky !== '') {
                $out[] = '<div class="ad-sticky" id="adSticky" style="position:fixed;bottom:0;left:0;right:0;z-index:90;background:var(--bg2);border-top:1px solid var(--line);padding:6px 36px 6px 8px;text-align:center"><button type="button" onclick="this.parentNode.remove()" style="position:absolute;right:8px;top:6px;border:0;background:transparent;color:var(--muted);font-size:18px;cursor:pointer" aria-label="Close ad">&times;</button>' . $sticky . '</div>';
            }
        }
    }
    $extra = trim(setting('body_end_code'));
    if ($extra !== '') { $out[] = $extra; }
    return implode("\n", $out);
}

/* ---------- pagination ---------- */
function paginate($total, $per, $page) {
    $pages = max(1, (int)ceil($total / $per));
    $page = max(1, min((int)$page, $pages));
    return [$page, $pages, ($page - 1) * $per];
}
function page_url($base, $n) { return $n <= 1 ? $base : $base . (strpos($base, '?') === false ? '?' : '&') . 'page=' . $n; }
function pagination($page, $pages, $base) {
    if ($pages <= 1) { return ''; }
    $h = '<nav class="pager" aria-label="Pagination">';
    if ($page > 1) { $h .= '<a href="' . e(page_url($base, $page - 1)) . '" rel="prev">&laquo; Prev</a>'; }
    $from = max(1, $page - 2); $to = min($pages, $page + 2);
    if ($from > 1) { $h .= '<a href="' . e(page_url($base, 1)) . '">1</a>' . ($from > 2 ? '<span>…</span>' : ''); }
    for ($i = $from; $i <= $to; $i++) { $h .= $i == $page ? '<b>' . $i . '</b>' : '<a href="' . e(page_url($base, $i)) . '">' . $i . '</a>'; }
    if ($to < $pages) { $h .= ($to < $pages - 1 ? '<span>…</span>' : '') . '<a href="' . e(page_url($base, $pages)) . '">' . $pages . '</a>'; }
    if ($page < $pages) { $h .= '<a href="' . e(page_url($base, $page + 1)) . '" rel="next">Next &raquo;</a>'; }
    return $h . '</nav>';
}

/* ---------- uploads ---------- */
function save_upload($field, $prefix = 'img') {
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) { return null; }
    $f = $_FILES[$field];
    if ($f['size'] > 3 * 1024 * 1024) { flash('File too large (max 3 MB).', 'err'); return null; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico'], true)) { flash('Only JPG, PNG, GIF, WEBP or ICO files are allowed.', 'err'); return null; }
    if ($ext !== 'ico' && !@getimagesize($f['tmp_name'])) { flash('That file is not a valid image.', 'err'); return null; }
    if (!is_dir(ROOT . '/uploads')) { @mkdir(ROOT . '/uploads', 0755, true); }
    $name = $prefix . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/uploads/' . $name)) { flash('Could not save the upload. Make the uploads/ folder writable.', 'err'); return null; }
    return 'uploads/' . $name;
}

/* ---------- views ---------- */
function jsonld($arr) { return '<script type="application/ld+json">' . json_encode($arr, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>'; }
function view($tpl, $data = [], $meta = []) {
    is_game_page(($meta['type'] ?? '') === 'game' || $tpl === 'game');
    extract($data);
    ob_start();
    include ROOT . '/templates/' . $tpl . '.php';
    $content = ob_get_clean();
    include ROOT . '/templates/layout.php';
}
function not_found() {
    http_response_code(404);
    view('404', [], ['title' => 'Page not found', 'robots' => 'noindex']);
    exit;
}
