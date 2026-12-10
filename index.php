<?php
require __DIR__ . '/includes/bootstrap.php';

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (BASE_PATH !== '' && strpos($path, BASE_PATH) === 0) { $path = substr($path, strlen(BASE_PATH)); }
$path = trim($path, '/');
if ($path === 'index.php') { $path = ''; }
$seg = $path === '' ? [] : explode('/', $path);
$route = $seg[0] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(8, min(60, (int)setting('per_page', 24)));
$site = setting('site_name', 'Gamevoo Online');

/* ---------- home ---------- */
if ($route === '' && count($seg) === 0) {
    $latest = rows('SELECT g.*, c.name cat_name FROM games g JOIN categories c ON c.id = g.category_id WHERE g.status = 1 ORDER BY g.created_at DESC, g.id DESC LIMIT 60');
    shuffle($latest);                                   // random order among the newest games
    $featured = rows('SELECT * FROM games WHERE status = 1 AND featured = 1 ORDER BY RAND() LIMIT 5');
    if (count($featured) < 5) { $featured = array_slice($latest, 0, 5); }
    $fids = array_column($featured, 'id');
    $latestShow = array_values(array_filter($latest, function ($g) use ($fids) { return !in_array($g['id'], $fids); }));
    $latestShow = array_slice($latestShow, 0, $perPage);
    $popular = rows('SELECT * FROM games WHERE status = 1 ORDER BY plays DESC, RAND() LIMIT 12');
    $cats = nav_categories();
    usort($cats, function ($a, $b) { return $b['n'] <=> $a['n']; });
    $catRows = [];
    foreach (array_slice($cats, 0, 4) as $c) {
        $catRows[] = [$c, rows('SELECT * FROM games WHERE status = 1 AND category_id = ? ORDER BY RAND() LIMIT 6', [$c['id']])];
    }
    $homePosts = max(0, min(20, (int)setting('home_posts', 6)));
    $posts = $homePosts > 0 ? rows('SELECT * FROM posts WHERE status = 1 ORDER BY created_at DESC LIMIT ' . $homePosts) : [];
    $total = (int)val('SELECT COUNT(*) FROM games WHERE status = 1');
    view('home', compact('featured', 'latestShow', 'popular', 'cats', 'catRows', 'posts', 'total'), [
        'title' => setting('meta_title', $site), 'description' => setting('meta_description'), 'canonical' => abs_url(''), 'home' => true,
    ]);
    exit;
}

/* ---------- single game ---------- */
if ($route === 'game' && isset($seg[1]) && count($seg) === 2) {
    $g = row('SELECT g.*, c.name cat_name, c.slug cat_slug FROM games g JOIN categories c ON c.id = g.category_id WHERE g.slug = ? AND g.status = 1', [$seg[1]]);
    if (!$g) { not_found(); }
    if (!preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) {
        q('UPDATE games SET plays = plays + 1 WHERE id = ?', [$g['id']]); $g['plays']++;
    }
    $related = rows('SELECT * FROM games WHERE status = 1 AND category_id = ? AND id <> ? ORDER BY RAND() LIMIT 12', [$g['category_id'], $g['id']]);
    if (count($related) < 12) {
        $ex = array_merge([$g['id']], array_column($related, 'id'));
        $more = rows('SELECT * FROM games WHERE status = 1 AND id NOT IN (' . implode(',', array_map('intval', $ex)) . ') ORDER BY RAND() LIMIT ' . (12 - count($related)));
        $related = array_merge($related, $more);
    }
    $desc = excerpt($g['description'], 155) ?: ('Play ' . $g['title'] . ' online for free on ' . $site . '.');
    view('game', compact('g', 'related'), [
        'title' => $g['title'] . ' - Play Free Online | ' . $site, 'description' => $desc,
        'canonical' => abs_url('game/' . $g['slug']), 'image' => asset($g['thumb']), 'type' => 'game',
    ]);
    exit;
}

/* ---------- all games ---------- */
if ($route === 'games' && count($seg) === 1) {
    $total = (int)val('SELECT COUNT(*) FROM games WHERE status = 1');
    list($page, $pages, $off) = paginate($total, $perPage, $page);
    $games = rows('SELECT * FROM games WHERE status = 1 ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $off);
    view('listing', ['heading' => 'All Games', 'intro' => 'Browse every free online game on ' . $site . ', newest first.', 'games' => $games, 'page' => $page, 'pages' => $pages, 'base' => url('games'), 'crumb' => null, 'total' => $total],
        ['title' => 'All Free Online Games' . ($page > 1 ? ' - Page ' . $page : '') . ' | ' . $site, 'description' => 'Browse all free online games on ' . $site . '. Puzzle, arcade, racing, sports and more.', 'canonical' => abs_url('games') . ($page > 1 ? '?page=' . $page : '')]);
    exit;
}

/* ---------- category ---------- */
if ($route === 'category' && isset($seg[1]) && count($seg) === 2) {
    $c = row('SELECT * FROM categories WHERE slug = ?', [$seg[1]]);
    if (!$c) { not_found(); }
    $total = (int)val('SELECT COUNT(*) FROM games WHERE status = 1 AND category_id = ?', [$c['id']]);
    list($page, $pages, $off) = paginate($total, $perPage, $page);
    $games = rows('SELECT * FROM games WHERE status = 1 AND category_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $off, [$c['id']]);
    $intro = trim($c['description'] ?? '') !== '' ? $c['description'] : 'Play the best free ' . $c['name'] . ' games online. ' . $total . ' games in this category, all playable instantly in your browser.';
    view('listing', ['heading' => $c['name'] . ' Games', 'intro' => $intro, 'games' => $games, 'page' => $page, 'pages' => $pages, 'base' => url('category/' . $c['slug']), 'crumb' => $c, 'total' => $total],
        ['title' => 'Free ' . $c['name'] . ' Games Online' . ($page > 1 ? ' - Page ' . $page : '') . ' | ' . $site, 'description' => excerpt($intro, 155), 'canonical' => abs_url('category/' . $c['slug']) . ($page > 1 ? '?page=' . $page : '')]);
    exit;
}

/* ---------- search ---------- */
if ($route === 'search' && count($seg) === 1) {
    $qs = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 60));
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $qs) . '%';
    $games = []; $total = 0; $pages = 1;
    if ($qs !== '') {
        $total = (int)val('SELECT COUNT(*) FROM games WHERE status = 1 AND title LIKE ?', [$like]);
        list($page, $pages, $off) = paginate($total, $perPage, $page);
        $games = rows('SELECT * FROM games WHERE status = 1 AND title LIKE ? ORDER BY plays DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $off, [$like]);
    }
    view('listing', ['heading' => $qs !== '' ? 'Search results for "' . $qs . '"' : 'Search games', 'intro' => $qs !== '' ? $total . ' game(s) found.' : 'Type a game name in the search box above.', 'games' => $games, 'page' => $page, 'pages' => $pages, 'base' => url('search') . '?q=' . urlencode($qs), 'crumb' => null, 'total' => $total],
        ['title' => 'Search | ' . $site, 'robots' => 'noindex,follow', 'canonical' => abs_url('search')]);
    exit;
}

/* ---------- blog ---------- */
if ($route === 'blog' && count($seg) === 1) {
    $per = max(4, min(30, (int)setting('blog_per_page', 10)));
    $total = (int)val('SELECT COUNT(*) FROM posts WHERE status = 1');
    list($page, $pages, $off) = paginate($total, $per, $page);
    $posts = rows('SELECT * FROM posts WHERE status = 1 ORDER BY created_at DESC LIMIT ' . $per . ' OFFSET ' . $off);
    view('blog', compact('posts', 'page', 'pages'), ['title' => 'Blog - Gaming Tips, Guides and News | ' . $site, 'description' => 'Articles, tips and guides about free online games from ' . $site . '.', 'canonical' => abs_url('blog') . ($page > 1 ? '?page=' . $page : '')]);
    exit;
}
if ($route === 'blog' && isset($seg[1]) && count($seg) === 2) {
    $post = row('SELECT * FROM posts WHERE slug = ? AND status = 1', [$seg[1]]);
    if (!$post) { not_found(); }
    $games = rows('SELECT * FROM games WHERE status = 1 ORDER BY RAND() LIMIT 4');
    $others = rows('SELECT * FROM posts WHERE status = 1 AND id <> ? ORDER BY created_at DESC LIMIT 3', [$post['id']]);
    view('post', compact('post', 'games', 'others'), [
        'title' => $post['title'] . ' | ' . $site, 'description' => excerpt($post['excerpt'] ?: $post['content'], 155),
        'canonical' => abs_url('blog/' . $post['slug']), 'image' => $post['image'] ? abs_url($post['image']) : '', 'type' => 'article',
    ]);
    exit;
}

/* ---------- sitemap ---------- */
if ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $u = function ($loc, $mod = null, $pri = '0.6') { return '<url><loc>' . e($loc) . '</loc>' . ($mod ? '<lastmod>' . date('Y-m-d', strtotime($mod)) . '</lastmod>' : '') . '<priority>' . $pri . '</priority></url>'; };
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    echo $u(abs_url(''), null, '1.0') . $u(abs_url('games'), null, '0.8') . $u(abs_url('blog'), null, '0.7');
    foreach (rows('SELECT slug FROM categories') as $r) { echo $u(abs_url('category/' . $r['slug']), null, '0.7'); }
    foreach (rows('SELECT slug, created_at FROM games WHERE status = 1 ORDER BY id DESC') as $r) { echo $u(abs_url('game/' . $r['slug']), $r['created_at'], '0.6'); }
    foreach (rows('SELECT slug, created_at FROM posts WHERE status = 1') as $r) { echo $u(abs_url('blog/' . $r['slug']), $r['created_at'], '0.6'); }
    foreach (rows('SELECT slug FROM pages') as $r) { echo $u(abs_url($r['slug']), null, '0.3'); }
    echo '</urlset>';
    exit;
}

/* ---------- static pages (about-us, privacy-policy, ...) ---------- */
if (count($seg) === 1) {
    $p = row('SELECT * FROM pages WHERE slug = ?', [$seg[0]]);
    if ($p) {
        $sent = false; $err = '';
        if ($p['slug'] === 'contact-us') {
            start_session();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                csrf_check();
                $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 100)); $email = trim(mb_substr((string)($_POST['email'] ?? ''), 0, 150)); $msg = trim(mb_substr((string)($_POST['message'] ?? ''), 0, 3000));
                if (!empty($_POST['website']) || time() - (int)($_SESSION['contact_t'] ?? 0) < 3) { $sent = true; }      // bot
                elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 5) { $err = 'Please fill in your name, a valid email and a message.'; }
                else {
                    q('INSERT INTO messages (name, email, message, created_at) VALUES (?,?,?,NOW())', [$name, $email, $msg]);
                    $sent = true;
                    $to = setting('contact_email');
                    if ($to && $to !== 'contact@example.com') { @mail($to, 'New message from ' . $site, "From: $name <$email>\n\n$msg", 'Reply-To: ' . $email); }
                }
            } else { $_SESSION['contact_t'] = time(); }
        }
        view('page', compact('p', 'sent', 'err'), ['title' => $p['title'] . ' | ' . $site, 'description' => excerpt(fill_tokens($p['content']), 155), 'canonical' => abs_url($p['slug'])]);
        exit;
    }
}

not_found();
