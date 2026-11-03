<?php

/*
| Downloads demo photos for the seed catalogue from the WordPress Photo
| Directory (wordpress.org/photos, every photo is CC0, no attribution needed)
| and crops them.
|
|   php database/seeders/fetch-images.php            fetch missing images
|   php database/seeders/fetch-images.php <slug>     refetch one image (skips photos already used)
|
| Output: public/uploads/seed/{products,categories,banners}/<slug>.jpg and
| public/uploads/seed/credits.json. Replace with real product photos later.
*/

$root = dirname(__DIR__, 2);
$catalog = require __DIR__.'/data/catalog.php';
$out = $root.'/public/uploads/seed';
@mkdir($out, 0777, true);
$creditsFile = $out.'/credits.json';
$credits = is_file($creditsFile) ? json_decode(file_get_contents($creditsFile), true) : [];
$only = $argv[1] ?? null;

function slugify(string $s): string
{
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
}

function http(string $url): ?string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 40,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (ShaheBazaarSeed; +https://faraitltd.com)', CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return $code === 200 ? $body : null;
}

/** Centre crop to the target ratio and resize. */
function cropSave(string $data, string $file, int $w, int $h): bool
{
    $im = @imagecreatefromstring($data);
    if (! $im) {
        return false;
    }
    $sw = imagesx($im); $sh = imagesy($im);
    $ratio = $w / $h;
    if ($sw / $sh > $ratio) { $cw = (int) ($sh * $ratio); $ch = $sh; $cx = (int) (($sw - $cw) / 2); $cy = 0; }
    else { $cw = $sw; $ch = (int) ($sw / $ratio); $cx = 0; $cy = (int) (($sh - $ch) / 2); }
    $dst = imagecreatetruecolor($w, $h);
    imagecopyresampled($dst, $im, 0, 0, $cx, $cy, $w, $h, $cw, $ch);
    @mkdir(dirname($file), 0777, true);
    return imagejpeg($dst, $file, 84);
}

/** Search the photo directory; returns [description, image url, page url] candidates. */
function search(string $q): array
{
    $json = json_decode((string) http('https://wordpress.org/photos/wp-json/wp/v2/photos?'.http_build_query(['search' => $q, 'per_page' => 40, '_embed' => 'wp:featuredmedia'])), true);
    usleep(400000);
    $list = [];
    foreach (is_array($json) ? $json : [] as $p) {
        $m = $p['_embedded']['wp:featuredmedia'][0] ?? null;
        $sizes = $m['media_details']['sizes'] ?? [];
        $url = $sizes['large']['source_url'] ?? $sizes['1536x1536']['source_url'] ?? $m['source_url'] ?? null;
        if (! $url) {
            continue;
        }
        $list[] = [
            'desc' => strtolower(trim(strip_tags($p['content']['rendered'] ?? ''))),
            'url' => $url,
            'page' => $p['link'] ?? '',
            'w' => (int) ($m['media_details']['width'] ?? 0),
            'h' => (int) ($m['media_details']['height'] ?? 0),
        ];
    }
    return $list;
}

$used = array_column($credits, 'url');

/**
 * Try the phrase, then each of its words. A photo counts only when its
 * description mentions one of the key words (keeps results on topic).
 */
function fetchOne(string $phrase, array $must, string $file, int $w, int $h, string $key, array &$credits, array &$used, bool $wide): bool
{
    $words = array_values(array_filter(explode(' ', strtolower($phrase)), fn ($x) => strlen($x) > 2));
    $must = $must ?: $words;
    $queries = array_unique(array_merge([$phrase], array_reverse($words)));
    foreach ($queries as $q) {
        foreach (search($q) as $c) {
            if (in_array($c['url'], $used, true)) {
                continue;
            }
            $hit = false;
            foreach ($must as $word) {
                if (preg_match('/\b'.preg_quote(rtrim($word, 's'), '/').'(s|es)?\b/', $c['desc'])) {
                    $hit = true;
                    break;
                }
            }
            if (! $hit || preg_match('/\b(woman|women|girl|man |men |person|people|child|face|selfie|portrait)\b/', $c['desc'])) {
                continue;
            }
            if ($wide && $c['w'] && $c['w'] < $c['h']) {
                continue;
            }
            $data = http($c['url']);
            if ($data && cropSave($data, $file, $w, $h)) {
                $used[] = $c['url'];
                $credits[$key] = ['url' => $c['url'], 'page' => $c['page'], 'description' => $c['desc'], 'license' => 'CC0 (WordPress Photo Directory)'];
                return true;
            }
        }
    }
    return false;
}

$jobs = [];
foreach ($catalog as $cat) {
    $jobs[] = ['categories/'.$cat['slug'], $cat['img'], $cat['must'] ?? [], 800, 800, false];
    foreach ($cat['products'] as $p) {
        $jobs[] = ['products/'.slugify($p['name']), $p['img'], $p['must'] ?? [], 900, 900, false];
    }
}
foreach ([
    'banners/grocery' => 'vegetables market', 'banners/spices' => 'spices', 'banners/gadgets' => 'headphones',
    'banners/fish' => 'fish market', 'banners/kitchen' => 'kitchen', 'banners/honey' => 'honey',
] as $key => $q) {
    $jobs[] = [$key, $q, [], 1600, 900, true];
}

$ok = 0; $fail = [];
foreach ($jobs as [$key, $query, $must, $w, $h, $wide]) {
    $file = "$out/$key.jpg";
    if ($only && basename($key) !== $only) {
        continue;
    }
    if (! $only && is_file($file)) {
        continue;
    }
    if (fetchOne($query, $must, $file, $w, $h, $key, $credits, $used, $wide)) {
        $ok++;
        echo "ok   $key  <- ".($credits[$key]['description'] ?? '')."\n";
    } else {
        $fail[] = $key;
        echo "FAIL $key ($query)\n";
    }
    file_put_contents($creditsFile, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}
echo "\nDone: $ok saved, ".count($fail)." failed\n".implode("\n", $fail)."\n";
