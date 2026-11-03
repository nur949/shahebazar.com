<?php

// php database/seeders/build-category-art.php : writes public/uploads/seed/category-art/<slug>.svg
$art = require __DIR__.'/data/category-art.php';
$dir = dirname(__DIR__, 2).'/public/uploads/seed/category-art';
@mkdir($dir, 0777, true);
// Presets plus per-shape overrides can repeat an attribute; SVG (XML) forbids that, so keep the last one.
$dedupe = function (string $markup): string {
    return preg_replace_callback('/<([a-z]+)((?:\s+[a-z\-:]+="[^"]*")+)\s*(\/?)>/i', function ($m) {
        preg_match_all('/([a-z\-:]+)="([^"]*)"/i', $m[2], $attrs, PREG_SET_ORDER);
        $kept = [];
        foreach ($attrs as [$_, $name, $value]) {
            unset($kept[$name]);
            $kept[$name] = $value;
        }
        $out = '<'.$m[1];
        foreach ($kept as $name => $value) {
            $out .= ' '.$name.'="'.$value.'"';
        }
        return $out.($m[3] ? '/>' : '>');
    }, $markup);
};
foreach ($art as $slug => $inner) {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="200" height="200">'.$dedupe(trim(preg_replace('/\s+/', ' ', $inner))).'</svg>';
    if (@simplexml_load_string($svg) === false) {
        echo "INVALID $slug\n";
    }
    file_put_contents("$dir/$slug.svg", $svg);
}
echo count($art)." illustrations written\n";
