<?php

/*
| Fetch one demo photo from Wikimedia Commons and crop it.
|
|   php database/seeders/fetch-commons.php products/<slug> "search words" [pick]
|
| Public domain and CC0 photos are preferred; CC BY and CC BY-SA photos are
| accepted and their attribution is stored in public/uploads/seed/credits.json,
| which feeds the Photo credits page. [pick] skips to the Nth match (0 based).
*/

[$_, $key, $query] = $argv + [null, null, null];
$pick = (int) ($argv[3] ?? 0);
if (! $key || ! $query) {
    fwrite(STDERR, "Usage: php fetch-commons.php products/<slug> \"search words\" [pick]\n");
    exit(1);
}

$root = dirname(__DIR__, 2);
$out = $root.'/public/uploads/seed';
$creditsFile = $out.'/credits.json';
$credits = is_file($creditsFile) ? json_decode(file_get_contents($creditsFile), true) : [];
[$w, $h] = str_starts_with($key, 'banners/') ? [1600, 900] : (str_starts_with($key, 'categories/') ? [800, 800] : [900, 900]);

function get(string $url): ?string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 60,
        CURLOPT_USERAGENT => 'ShaheBazaarSeed/1.0 (https://faraitltd.com; demo catalogue)', CURLOPT_SSL_VERIFYPEER => false]);
    $body = curl_exec($ch);
    return curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200 ? $body : null;
}

$api = 'https://commons.wikimedia.org/w/api.php?'.http_build_query([
    'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrnamespace' => 6, 'gsrlimit' => 40,
    'gsrsearch' => $query.' filetype:bitmap', 'prop' => 'imageinfo', 'iiprop' => 'url|size|extmetadata',
    'iiextmetadatafilter' => 'LicenseShortName|Artist|LicenseUrl', 'iiurlwidth' => max($w, 1200),
]);
$pages = json_decode((string) get($api), true)['query']['pages'] ?? [];
uasort($pages, fn ($a, $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

$rank = function (string $license): int {
    $l = strtolower($license);
    return match (true) {
        str_contains($l, 'public domain'), str_contains($l, 'cc0'), $l === 'pd' => 0,
        preg_match('/^cc by(-sa)? [0-9.]+$/', $l) === 1 => 1,
        default => 9,
    };
};

$candidates = [];
foreach ($pages as $p) {
    $ii = $p['imageinfo'][0] ?? null;
    if (! $ii || ($ii['width'] ?? 0) < 700 || ($ii['height'] ?? 0) < 500) {
        continue;
    }
    $license = $ii['extmetadata']['LicenseShortName']['value'] ?? '';
    if ($rank($license) > 1) {
        continue;
    }
    $candidates[] = ['title' => $p['title'], 'url' => $ii['thumburl'] ?? $ii['url'], 'page' => $ii['descriptionurl'] ?? '',
        'license' => $license, 'artist' => trim(strip_tags($ii['extmetadata']['Artist']['value'] ?? 'Unknown')), 'rank' => $rank($license)];
}
// Keep search relevance, but let public domain photos win within the first few results.
$top = array_slice($candidates, 0, 5);
usort($top, fn ($a, $b) => $a['rank'] <=> $b['rank']);
$candidates = array_merge($top, array_slice($candidates, 5));
$c = $candidates[$pick] ?? null;
if (! $c) {
    echo "FAIL $key ($query): no usable photo\n";
    exit(2);
}

$data = get($c['url']);
$im = $data ? @imagecreatefromstring($data) : null;
if (! $im) {
    echo "FAIL $key: download\n";
    exit(3);
}
$sw = imagesx($im); $sh = imagesy($im); $ratio = $w / $h;
if ($sw / $sh > $ratio) { $cw = (int) ($sh * $ratio); $ch = $sh; $cx = (int) (($sw - $cw) / 2); $cy = 0; }
else { $cw = $sw; $ch = (int) ($sw / $ratio); $cx = 0; $cy = (int) (($sh - $ch) / 2); }
$dst = imagecreatetruecolor($w, $h);
imagecopyresampled($dst, $im, 0, 0, $cx, $cy, $w, $h, $cw, $ch);
@mkdir(dirname("$out/$key.jpg"), 0777, true);
imagejpeg($dst, "$out/$key.jpg", 84);

$credits[$key] = ['url' => $c['url'], 'page' => $c['page'], 'title' => preg_replace('/^File:/', '', $c['title']), 'creator' => $c['artist'], 'license' => $c['license'].' (Wikimedia Commons)'];
file_put_contents($creditsFile, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo "ok   $key <- {$c['title']} [{$c['license']}]\n";
