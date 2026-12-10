<?php
$links = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['act'] ?? '') === 'generate') {
        $robots = "User-agent: *\nAllow: /\nDisallow: " . rtrim(BASE_PATH, '/') . "/adminpannel/\nDisallow: " . rtrim(BASE_PATH, '/') . "/install/\nDisallow: " . rtrim(BASE_PATH, '/') . "/search\n\nSitemap: " . abs_url('sitemap.xml') . "\n";
        $ok = @file_put_contents(ROOT . '/robots.txt', $robots) !== false;
        $_SESSION['gen'] = true;
        flash($ok ? 'Done! robots.txt was written and your sitemap is ready (it updates itself automatically).' : 'Sitemap is ready, but robots.txt could not be written (folder not writable).', $ok ? 'ok' : 'err');
        redirect(aurl('tools'));
    }
}
$gen = !empty($_SESSION['gen']); unset($_SESSION['gen']);
$counts = ['games' => (int)val('SELECT COUNT(*) FROM games WHERE status = 1'), 'cats' => (int)val('SELECT COUNT(*) FROM categories'), 'posts' => (int)val('SELECT COUNT(*) FROM posts WHERE status = 1'), 'pages' => (int)val('SELECT COUNT(*) FROM pages')];
$checks = [
    'PHP version ' . PHP_VERSION => PHP_VERSION_ID >= 70400, 'cURL (live game fetching)' => function_exists('curl_init'), 'uploads/ writable' => is_writable(ROOT . '/uploads'),
    'head.txt writable' => is_writable(ROOT . '/head.txt'), 'ads.txt writable' => is_writable(ROOT . '/ads.txt'), 'Site folder writable (robots.txt)' => is_writable(ROOT),
];
?>
<div class="panel"><h3>Generate site links (sitemap &amp; robots.txt)</h3>
  <p class="muted">Creates <code>robots.txt</code> and shows the links to submit to Google Search Console. The sitemap lists the home page, all games, categories, articles and pages, and always stays up to date.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="generate"><button class="btn">🔗 Generate sitemap &amp; links</button></form>
  <?php if ($gen || is_file(ROOT . '/robots.txt')): ?>
  <div class="linkbox"><p><b>Sitemap URL (submit this):</b> <a href="<?= e(abs_url('sitemap.xml')) ?>" target="_blank"><?= e(abs_url('sitemap.xml')) ?></a></p>
    <p><b>Your pages:</b></p><ul class="linklist">
      <li><a target="_blank" href="<?= e(abs_url('')) ?>"><?= e(abs_url('')) ?></a> (home)</li><li><a target="_blank" href="<?= e(abs_url('games')) ?>"><?= e(abs_url('games')) ?></a></li><li><a target="_blank" href="<?= e(abs_url('blog')) ?>"><?= e(abs_url('blog')) ?></a></li>
      <?php foreach (rows('SELECT slug FROM pages ORDER BY sort') as $r): ?><li><a target="_blank" href="<?= e(abs_url($r['slug'])) ?>"><?= e(abs_url($r['slug'])) ?></a></li><?php endforeach; ?>
      <?php foreach (rows('SELECT slug FROM categories ORDER BY name') as $r): ?><li><a target="_blank" href="<?= e(abs_url('category/' . $r['slug'])) ?>"><?= e(abs_url('category/' . $r['slug'])) ?></a></li><?php endforeach; ?>
    </ul><p class="muted small">+ <?= number_format($counts['games']) ?> game pages (<code>/game/game-name</code>) and <?= $counts['posts'] ?> articles are included in the sitemap.</p></div>
  <?php endif; ?></div>
<div class="panel"><h3>System check</h3><ul class="checklist"><?php foreach ($checks as $l => $ok): ?><li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✔' : '✖' ?> <?= e($l) ?></li><?php endforeach; ?></ul></div>
