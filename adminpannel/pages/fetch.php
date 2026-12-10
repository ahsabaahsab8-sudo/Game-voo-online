<?php
$sources = fetch_sources();
$fetched = $_SESSION['fetched'] ?? [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'fetch') {
        $src = array_key_exists($_POST['source'] ?? '', $sources) ? $_POST['source'] : 'catalog';
        list($list, $err) = fetch_games($src, (int)($_POST['count'] ?? 50), trim($_POST['category'] ?? ''));
        if ($err && !$list) { flash($err, 'err'); $_SESSION['fetched'] = []; }
        else { $_SESSION['fetched'] = $list; flash(count($list) . ' new games fetched. Tick the ones you want, then press Install & Publish.'); }
        $_SESSION['fetch_src'] = $src;
    } elseif ($do === 'install') {
        $idx = array_map('intval', $_POST['pick'] ?? []); $n = 0; $cats = [];
        foreach ($idx as $i) {
            if (!isset($fetched[$i])) { continue; }
            if (add_game($fetched[$i], 1)) { $n++; $cats[$fetched[$i]['c']] = 1; }
        }
        $_SESSION['fetched'] = [];
        flash($n ? "$n games installed and published across " . count($cats) . ' categories. They are live on your site now.' : 'No games were installed (nothing selected or all duplicates).', $n ? 'ok' : 'err');
        redirect(aurl('fetch'));
    } elseif ($do === 'clear') { $_SESSION['fetched'] = []; redirect(aurl('fetch')); }
    redirect(aurl('fetch'));
}
$cats = rows('SELECT name FROM categories ORDER BY name');
$all = json_decode((string)@file_get_contents(ROOT . '/data/catalog.json'), true) ?: [];
$pool = 0; foreach ($all as $g) { if (!game_exists($g['u'])) { $pool++; } }
?>
<form method="post" class="panel form"><?= csrf_field() ?><input type="hidden" name="do" value="fetch">
  <h3>1. Fetch games</h3>
  <div class="cols3">
    <label>Source<select name="source"><?php foreach ($sources as $k => $v): ?><option value="<?= e($k) ?>" <?= ($_SESSION['fetch_src'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>How many<select name="count"><?php foreach ([20, 30, 50, 100] as $n): ?><option <?= $n == 50 ? 'selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label>
    <label>Category <small>(optional)</small><select name="category"><option value="">Any (random mix)</option><?php foreach ($cats as $c): ?><option><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
  </div>
  <p class="muted small">Built-in catalog: <b><?= (int)$pool ?></b> games not yet installed. The list is random and never includes games you already have.</p>
  <div class="actions"><button class="btn">⬇️ Fetch Games</button></div>
</form>
<?php if ($fetched): ?>
<form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="do" value="install">
  <div class="bar-row"><h3 style="margin:0">2. Select &amp; install (<span id="selCount">0</span> of <?= count($fetched) ?> selected)</h3>
    <div><label class="chk"><input type="checkbox" data-all="pick" checked> Select all</label> <button class="btn">✅ Install &amp; Publish selected</button> <button class="btn btn-sm btn-ghost" name="do" value="clear" formnovalidate>Clear</button></div></div>
  <div class="fetch-grid">
  <?php foreach ($fetched as $i => $g): ?>
    <label class="fcard"><input type="checkbox" name="pick[]" value="<?= $i ?>" checked><img loading="lazy" src="<?= e($g['i']) ?>" alt=""><b><?= e($g['t']) ?></b><small><?= e($g['c']) ?></small></label>
  <?php endforeach; ?></div>
</form>
<?php endif; ?>
