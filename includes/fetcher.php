<?php
/** Fetch games from GameMonetize, GameDistribution, GamePix or the bundled catalog. */

function http_get($url, $timeout = 25) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; ArcadeFetcher/1.0)', CURLOPT_SSL_VERIFYPEER => true]);
        $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
        if ($body !== false && $code >= 200 && $code < 300) { return [$body, null]; }
        return [null, $err ?: ('HTTP ' . $code)];
    }
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'header' => "User-Agent: Mozilla/5.0 (compatible; ArcadeFetcher/1.0)\r\n"]]);
    $body = @file_get_contents($url, false, $ctx);
    return $body === false ? [null, 'Request failed (enable cURL or allow_url_fopen on your host)'] : [$body, null];
}

function fetch_sources() {
    return [
        'catalog' => 'Built-in catalog (offline, always works)',
        'gamemonetize' => 'GameMonetize (live feed)',
        'gamedistribution' => 'GameDistribution (live feed)',
        'gamepix' => 'GamePix (live feed, needs SID)',
    ];
}

/** Returns [games[], error|null]. Games exclude ones already installed. */
function fetch_games($source, $count = 50, $category = '') {
    $count = max(1, min(100, (int)$count));
    $list = []; $err = null;

    if ($source === 'catalog') {
        $all = json_decode((string)@file_get_contents(ROOT . '/data/catalog.json'), true) ?: [];
        foreach ($all as $g) {
            if ($category !== '' && strcasecmp($g['c'], $category) !== 0) { continue; }
            $list[] = ['t' => $g['t'], 'd' => $g['d'], 'i' => $g['i'], 'b' => '', 'u' => $g['u'], 'c' => $g['c'], 'src' => 'catalog'];
        }
    } elseif ($source === 'gamemonetize') {
        $cat = $category !== '' ? rawurlencode($category) : 'All';
        $pop = random_int(0, 1) ? 'newest' : 'popular';
        foreach ([random_int(1, 6), 1] as $pg) {
            list($body, $err) = http_get("https://gamemonetize.com/rssfeed.php?format=json&category=$cat&type=html5&popularity=$pop&company=All&amount=100&page=$pg");
            $data = $body ? json_decode($body, true) : null;
            if (is_array($data) && $data) {
                foreach ($data as $g) {
                    if (empty($g['title']) || empty($g['url']) || empty($g['thumb'])) { continue; }
                    $list[] = ['t' => $g['title'], 'd' => $g['description'] ?? '', 'i' => $g['thumb'], 'b' => '', 'u' => $g['url'], 'c' => $g['category'] ?? 'Arcade', 'src' => 'gamemonetize'];
                }
                $err = null; break;
            }
            $err = $err ?: 'Feed returned no data';
        }
    } elseif ($source === 'gamedistribution') {
        $cat = $category !== '' ? rawurlencode($category) : 'All';
        foreach ([random_int(1, 6), 1] as $pg) {
            list($body, $err) = http_get("https://catalog.api.gamedistribution.com/api/v2.0/rss/All/?collection=all&categories=$cat&tags=All&subType=all&type=html5&mobile=all&rewarded=all&amount=100&page=$pg&format=json");
            $data = $body ? json_decode($body, true) : null;
            if (is_array($data) && $data) {
                foreach ($data as $g) {
                    if (empty($g['Title']) || empty($g['Url']) || empty($g['Asset'][0])) { continue; }
                    $b = $g['Asset'][4] ?? ($g['Asset'][3] ?? '');
                    $list[] = ['t' => $g['Title'], 'd' => $g['Description'] ?? '', 'i' => $g['Asset'][0], 'b' => $b, 'u' => $g['Url'], 'c' => $g['Category'][0] ?? 'Arcade', 'src' => 'gamedistribution'];
                }
                $err = null; break;
            }
            $err = $err ?: 'Feed returned no data';
        }
    } elseif ($source === 'gamepix') {
        $sid = trim(setting('gp_sid'));
        if ($sid === '') { return [[], 'Add your GamePix SID in Settings > Games first (free at gamepix.com).']; }
        foreach ([random_int(1, 5), 1] as $pg) {
            $u = 'https://feeds.gamepix.com/v1/json?sid=' . rawurlencode($sid) . '&pagination=96&page=' . $pg . ($category !== '' ? '&category=' . rawurlencode($category) : '');
            list($body, $err) = http_get($u);
            $data = $body ? json_decode($body, true) : null;
            if (!empty($data['items'])) {
                foreach ($data['items'] as $g) {
                    if (empty($g['title']) || empty($g['url']) || empty($g['image'])) { continue; }
                    $list[] = ['t' => $g['title'], 'd' => $g['description'] ?? '', 'i' => $g['image'], 'b' => $g['banner_image'] ?? '', 'u' => $g['url'], 'c' => ucfirst($g['category'] ?? 'Arcade'), 'src' => 'gamepix'];
                }
                $err = null; break;
            }
            $err = $err ?: 'Feed returned no data';
        }
    } else {
        return [[], 'Unknown source.'];
    }

    // drop already-installed and duplicate entries, then pick randomly
    $out = []; $seen = [];
    shuffle($list);
    foreach ($list as $g) {
        $h = md5(norm_url($g['u']));
        if (isset($seen[$h]) || game_exists($g['u'])) { continue; }
        $seen[$h] = 1;
        $g['d'] = clean_text($g['d'], 1500);
        $out[] = $g;
        if (count($out) >= $count) { break; }
    }
    if (!$out && !$err) { $err = 'No new games found for this selection - everything from it is already installed. Try another category or source.'; }
    return [$out, $err];
}
