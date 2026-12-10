<?php
$slots = [
    'header' => ['Below header (every page)', '728x90 Leaderboard / Responsive'],
    'home' => ['Home & listing top', '728x90 / Native Banner / In-Feed'],
    'home_mid' => ['Home — between New & Most Played', '728x90 / Native Banner'],
    'home_cat' => ['Home — before Category rows', '728x90 / Native Banner'],
    'home_cat_1' => ['Home — after Category row 1', '728x90 / Native Banner'],
    'home_cat_2' => ['Home — after Category row 2', '728x90 / Native Banner'],
    'home_cat_3' => ['Home — after Category row 3', '728x90 / Native Banner'],
    'home_cat_4' => ['Home — after Category row 4', '728x90 / Native Banner'],
    'home_bottom' => ['Home — above About section', '728x90 / Native Banner'],
    'listing_bottom' => ['Listing / Search / Category bottom', '728x90 / Native Banner'],
    'game_top' => ['Game page — above player', '728x90 / Responsive'],
    'game_below' => ['Game page — below player', '728x90 / 468x60 / Responsive'],
    'game_side' => ['Game page — sidebar top', '300x250 / 160x600'],
    'game_side_bottom' => ['Game page — sidebar bottom', '300x250 / 160x600'],
    'game_related' => ['Game page — above Related Games', '728x90 / Native Banner'],
    'article' => ['Blog article — top', 'In-Article / Native / 300x250'],
    'article_bottom' => ['Blog article — bottom', '728x90 / Native Banner'],
    'blog_list' => ['Blog listing — top', '728x90 / Native Banner'],
    'blog_bottom' => ['Blog listing — bottom', '728x90 / Native Banner'],
    'page_top' => ['Static pages — top', '728x90 / Responsive'],
    'page_bottom' => ['Static pages — bottom', '728x90 / Responsive'],
    'footer' => ['Above footer (every page)', '728x90 / Native Banner'],
];
$modes = [
    'adsterra_first' => '1st Adsterra (fallback to AdSense if slot empty)',
    'both_adsterra_first' => 'Both Active (Adsterra 1st, AdSense 2nd)',
    'both_adsense_first' => 'Both Active (AdSense 1st, Adsterra 2nd)',
    'adsense_first' => '1st AdSense (fallback to Adsterra if slot empty)',
    'adsterra_only' => 'Adsterra Only',
    'adsense_only' => 'Google AdSense Only',
];
$headFile = ROOT . '/head.txt';
$adsFile = ROOT . '/ads.txt';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $okAll = true;
    if (@file_put_contents($headFile, (string)($_POST['head'] ?? '')) === false) {
        $okAll = false;
        flash('head.txt is not writable - set file permission to 644/664 or edit it via FTP.', 'err');
    }
    if (@file_put_contents($adsFile, (string)($_POST['ads'] ?? '')) === false) {
        $okAll = false;
        flash('ads.txt is not writable.', 'err');
    }

    set_setting('ads_enabled', isset($_POST['ads_enabled']) ? '1' : '0');
    set_setting('no_ads_on_game', isset($_POST['no_ads_on_game']) ? '1' : '0');
    $m = $_POST['ad_mode'] ?? 'adsterra_first';
    set_setting('ad_mode', array_key_exists($m, $modes) ? $m : 'adsterra_first');
    set_setting('ad_show_label', isset($_POST['ad_show_label']) ? '1' : '0');

    // Adsterra
    set_setting('adsterra_enabled', isset($_POST['adsterra_enabled']) ? '1' : '0');
    set_setting('adsterra_popunder', (string)($_POST['adsterra_popunder'] ?? ''));
    set_setting('adsterra_popunder_pos', ($_POST['adsterra_popunder_pos'] ?? 'body') === 'head' ? 'head' : 'body');
    set_setting('adsterra_socialbar', (string)($_POST['adsterra_socialbar'] ?? ''));
    set_setting('adsterra_smartlink', trim((string)($_POST['adsterra_smartlink'] ?? '')));
    set_setting('adsterra_smartlink_2', trim((string)($_POST['adsterra_smartlink_2'] ?? '')));
    set_setting('adsterra_smartlink_3', trim((string)($_POST['adsterra_smartlink_3'] ?? '')));
    set_setting('adsterra_smartlink_interval', (string)max(5, min(600, (int)($_POST['adsterra_smartlink_interval'] ?? 30))));
    set_setting('adsterra_sticky_bottom', (string)($_POST['adsterra_sticky_bottom'] ?? ''));
    set_setting('adsterra_default_wide', (string)($_POST['adsterra_default_wide'] ?? ''));
    set_setting('adsterra_default_side', (string)($_POST['adsterra_default_side'] ?? ''));
    foreach (array_keys($slots) as $k) {
        set_setting('adsterra_' . $k, (string)($_POST['adsterra_' . $k] ?? ''));
    }

    // Google AdSense
    set_setting('adsense_enabled', isset($_POST['adsense_enabled']) ? '1' : '0');
    set_setting('adsense_pub_id', trim((string)($_POST['adsense_pub_id'] ?? '')));
    set_setting('adsense_auto_ads', isset($_POST['adsense_auto_ads']) ? '1' : '0');
    foreach (array_keys($slots) as $k) {
        set_setting('adsense_' . $k, (string)($_POST['adsense_' . $k] ?? ''));
    }

    // Custom / Fallback slots & scripts
    set_setting('body_end_code', (string)($_POST['body_end_code'] ?? ''));
    foreach (array_keys($slots) as $k) {
        set_setting('ad_' . $k, (string)($_POST['ad_' . $k] ?? ''));
    }

    if ($okAll) { flash('Advertisement settings saved and live on your site.'); }
    redirect(aurl('code'));
}

$adsOn = setting('ads_enabled', '0') === '1';
$noAdsOnGame = setting('no_ads_on_game', '0') === '1';
$adMode = setting('ad_mode', 'adsterra_first');
$showLbl = setting('ad_show_label', '1') === '1';
$asOn = setting('adsterra_enabled', '0') === '1';
$gaOn = setting('adsense_enabled', '0') === '1';
$gaAuto = setting('adsense_auto_ads', '0') === '1';
$popPos = setting('adsterra_popunder_pos', 'body');
?>
<form method="post" class="panel form"><?= csrf_field() ?>
  <h3>Advertisement Control Center</h3>
  <div class="ad-summary">
    <label class="chk"><input type="checkbox" name="ads_enabled" <?= $adsOn ? 'checked' : '' ?>> <b>Master Switch:</b> Enable advertisements on site</label>
    <label class="chk"><input type="checkbox" name="no_ads_on_game" <?= $noAdsOnGame ? 'checked' : '' ?>> <b>Clean Gameplay:</b> Disable site ads &amp; popunders on game play pages</label>
    <label class="chk"><input type="checkbox" name="ad_show_label" <?= $showLbl ? 'checked' : '' ?>> Show "Advertisement" label above banners</label>
  </div>
  <div class="cols">
    <label>Ad Network Priority &amp; Mode
      <select name="ad_mode">
        <?php foreach ($modes as $k => $lbl): ?>
        <option value="<?= e($k) ?>" <?= $adMode === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="ad-status-row">
      <span class="badge <?= $asOn ? 'b-ok' : 'b-off' ?>">1st: Adsterra <?= $asOn ? 'ON' : 'OFF' ?></span>
      <span class="badge <?= $gaOn ? 'b-ok' : 'b-off' ?>">2nd: AdSense <?= $gaOn ? 'ON' : 'OFF' ?></span>
    </div>
  </div>

  <div class="ad-tabs" role="tablist">
    <button type="button" class="ad-tab on" data-tab="adsterra">1. Adsterra Ads</button>
    <button type="button" class="ad-tab" data-tab="adsense">2. Google AdSense</button>
    <button type="button" class="ad-tab" data-tab="custom">3. Custom Scripts &amp; head.txt</button>
  </div>

  <div class="ad-pane on" id="pane-adsterra">
    <div class="bar-row">
      <h3 style="margin:0">Adsterra Configuration</h3>
      <label class="chk"><input type="checkbox" name="adsterra_enabled" <?= $asOn ? 'checked' : '' ?>> Enable Adsterra</label>
    </div>
    <p class="muted small">Paste your Adsterra Popunder, Social Bar, Native Banner, or Display Banner script tags directly below.</p>
    <div class="cols">
      <label>Popunder Script <small>(paste &lt;script&gt;...&lt;/script&gt;)</small>
        <textarea name="adsterra_popunder" rows="3" class="mono" placeholder="<script type='text/javascript' src='//...'></script>"><?= e(setting('adsterra_popunder')) ?></textarea>
      </label>
      <label>Social Bar Script <small>(loaded cleanly before &lt;/body&gt;)</small>
        <textarea name="adsterra_socialbar" rows="3" class="mono" placeholder="<script type='text/javascript' src='//...'></script>"><?= e(setting('adsterra_socialbar')) ?></textarea>
      </label>
    </div>
    <label>Popunder Placement
      <select name="adsterra_popunder_pos" style="max-width:320px">
        <option value="body" <?= $popPos === 'body' ? 'selected' : '' ?>>Before &lt;/body&gt; (Recommended - fastest load)</option>
        <option value="head" <?= $popPos === 'head' ? 'selected' : '' ?>>Inside &lt;head&gt;</option>
      </select>
    </label>
    <div class="cols">
      <label>Smartlink URL #1 <small>(rotates on click with cooldown)</small>
        <input name="adsterra_smartlink" value="<?= e(setting('adsterra_smartlink')) ?>" placeholder="https://...">
      </label>
      <label>Smartlink URL #2 <small>(optional rotation)</small>
        <input name="adsterra_smartlink_2" value="<?= e(setting('adsterra_smartlink_2')) ?>" placeholder="https://...">
      </label>
    </div>
    <div class="cols">
      <label>Smartlink URL #3 <small>(optional rotation)</small>
        <input name="adsterra_smartlink_3" value="<?= e(setting('adsterra_smartlink_3')) ?>" placeholder="https://...">
      </label>
      <label>Smartlink Cooldown (seconds) <small>(default: 30 seconds)</small>
        <input type="number" min="5" max="600" name="adsterra_smartlink_interval" value="<?= e(setting('adsterra_smartlink_interval', 30)) ?>">
      </label>
    </div>
    <label>Sticky Bottom Floating Banner <small>(stays pinned at bottom of screen across all pages)</small>
      <textarea name="adsterra_sticky_bottom" rows="2" class="mono" placeholder="Paste 320x50 / 728x90 sticky banner code"><?= e(setting('adsterra_sticky_bottom')) ?></textarea>
    </label>
    <h3>Auto-Fill Banners <small class="muted">(paste once to fill every empty banner zone site-wide)</small></h3>
    <div class="cols">
      <label>Default Wide Banner <small>(auto-fills all 12 wide slots unless overridden below)</small>
        <textarea name="adsterra_default_wide" rows="3" class="mono" placeholder="Paste 728x90 or Native Banner code"><?= e(setting('adsterra_default_wide')) ?></textarea>
      </label>
      <label>Default Sidebar Banner <small>(auto-fills game sidebar top &amp; bottom)</small>
        <textarea name="adsterra_default_side" rows="3" class="mono" placeholder="Paste 300x250 or 160x600 code"><?= e(setting('adsterra_default_side')) ?></textarea>
      </label>
    </div>
    <h3>Adsterra Banner &amp; Native Slots (Optional Overrides)</h3>
    <div class="cols">
      <?php foreach ($slots as $k => $info): ?>
      <label><?= e($info[0]) ?> <small>(<?= e($info[1]) ?>)</small>
        <textarea name="adsterra_<?= $k ?>" rows="3" class="mono" placeholder="Paste Adsterra banner or native code"><?= e(setting('adsterra_' . $k)) ?></textarea>
      </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="ad-pane" id="pane-adsense">
    <div class="bar-row">
      <h3 style="margin:0">Google AdSense Configuration</h3>
      <label class="chk"><input type="checkbox" name="adsense_enabled" <?= $gaOn ? 'checked' : '' ?>> Enable AdSense</label>
    </div>
    <div class="cols">
      <label>AdSense Publisher ID <small>(e.g. ca-pub-1234567890123456)</small>
        <input name="adsense_pub_id" id="gaPubInput" value="<?= e(setting('adsense_pub_id')) ?>" placeholder="ca-pub-XXXXXXXXXXXXXXXX">
      </label>
      <div class="checks" style="padding-top:20px">
        <label><input type="checkbox" name="adsense_auto_ads" <?= $gaAuto ? 'checked' : '' ?>> Enable Auto Ads script in &lt;head&gt;</label>
      </div>
    </div>
    <label>ads.txt <small>- served at <a href="<?= e(abs_url('ads.txt')) ?>" target="_blank"><?= e(abs_url('ads.txt')) ?></a></small>
      <textarea name="ads" id="adsTxtArea" rows="3" class="mono" placeholder="google.com, pub-XXXXXXXXXXXXXXXX, DIRECT, f08c47fec0942fa0"><?= e(is_file($adsFile) ? file_get_contents($adsFile) : '') ?></textarea>
    </label>
    <p class="muted small" style="margin-top:-6px">
      <button type="button" class="btn btn-sm btn-ghost" id="fillAdsTxtBtn">Auto-fill ads.txt line from Publisher ID</button>
    </p>
    <h3>AdSense Manual Ad Units</h3>
    <div class="cols">
      <?php foreach ($slots as $k => $info): ?>
      <label><?= e($info[0]) ?> <small>(<?= e($info[1]) ?>)</small>
        <textarea name="adsense_<?= $k ?>" rows="3" class="mono" placeholder="Paste AdSense &lt;ins class=&quot;adsbygoogle&quot;...&gt; unit code"><?= e(setting('adsense_' . $k)) ?></textarea>
      </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="ad-pane" id="pane-custom">
    <h3>head.txt <small class="muted">- inserted inside &lt;head&gt; of every page</small></h3>
    <p class="muted small">Paste Google Analytics, Search Console verification meta tag, or any custom head code.</p>
    <textarea name="head" rows="6" class="mono"><?= e(is_file($headFile) ? file_get_contents($headFile) : '') ?></textarea>
    <h3>Footer / Body End Scripts <small class="muted">- inserted before &lt;/body&gt;</small></h3>
    <textarea name="body_end_code" rows="4" class="mono" placeholder="Optional custom scripts before </body>"><?= e(setting('body_end_code')) ?></textarea>
    <h3>Additional / Fallback Manual Ad Slots <small class="muted">(optional - rendered alongside active network)</small></h3>
    <div class="cols">
      <?php foreach ($slots as $k => $info): ?>
      <label><?= e($info[0]) ?>
        <textarea name="ad_<?= $k ?>" rows="2" class="mono"><?= e(setting('ad_' . $k)) ?></textarea>
      </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="actions"><button class="btn">Save all advertisement settings</button></div>
</form>

<script>
(function(){
  var tabs=document.querySelectorAll('.ad-tab'), panes=document.querySelectorAll('.ad-pane');
  tabs.forEach(function(t){
    t.addEventListener('click',function(){
      tabs.forEach(function(x){x.classList.remove('on')});
      panes.forEach(function(p){p.classList.remove('on')});
      t.classList.add('on');
      var el=document.getElementById('pane-'+t.getAttribute('data-tab'));
      if(el) el.classList.add('on');
    });
  });
  var fb=document.getElementById('fillAdsTxtBtn');
  if(fb){
    fb.addEventListener('click',function(){
      var pub=(document.getElementById('gaPubInput').value||'').replace(/\s+/g,'').replace(/^ca-/i,'');
      if(!/^pub-\d+$/i.test(pub)){ alert('Enter a valid Publisher ID first (e.g. ca-pub-1234567890123456).'); return; }
      var line='google.com, '+pub.toLowerCase()+', DIRECT, f08c47fec0942fa0';
      var ta=document.getElementById('adsTxtArea');
      if(ta.value.indexOf(line)===-1){ ta.value=(ta.value.trim()?ta.value.trim()+'\n':'')+line; }
    });
  }
})();
</script>
