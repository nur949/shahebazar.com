<?php

/*
| Category illustrations: one hand-drawn style set (dark brown outline, warm flat
| colours). Each entry is the inner SVG markup for a 200 x 200 viewBox.
| database/seeders/build-category-art.php writes them to public/uploads/seed/category-art/<slug>.svg
*/

$o = '#4a2f1d';      // outline
$s = 'stroke="'.$o.'" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"';
$t = 'stroke="'.$o.'" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" fill="none"';
$shadow = '<ellipse cx="100" cy="178" rx="62" ry="7" fill="#e9dccb"/>';

return [
    'food' => $shadow.'
        <path d="M58 70h84v8c10 4 14 14 14 26v52c0 12-8 20-20 20H64c-12 0-20-8-20-20v-52c0-12 4-22 14-26z" fill="#f4a51c" '.$s.'/>
        <rect x="54" y="52" width="92" height="20" rx="6" fill="#c9792b" '.$s.'/>
        <path d="M60 100h80v40H60z" fill="#fff4dc" '.$s.'/>
        <path d="M76 112c8-6 16 6 24 0s16 6 24 0" '.$t.'/>
        <path d="M84 126h32" '.$t.'/>
        <path d="M150 44c10 6 14 16 10 26-3 8-11 10-15 6" fill="#f4a51c" '.$s.'/>
        <path d="M128 30l26 24" '.$s.' fill="none"/>
        <ellipse cx="125" cy="28" rx="8" ry="5" fill="#c9792b" '.$s.' transform="rotate(42 125 28)"/>
        <path d="M64 150c4 8 12 10 20 10" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round" opacity=".7"/>',

    'gadget' => $shadow.'
        <path d="M50 110c0-34 22-60 50-60s50 26 50 60" fill="none" '.$s.' stroke-width="10"/>
        <path d="M50 110c0-34 22-60 50-60s50 26 50 60" fill="none" stroke="#3a3f46" stroke-width="5" stroke-linecap="round"/>
        <rect x="36" y="100" width="30" height="52" rx="12" fill="#3a3f46" '.$s.'/>
        <rect x="134" y="100" width="30" height="52" rx="12" fill="#3a3f46" '.$s.'/>
        <rect x="58" y="108" width="14" height="36" rx="6" fill="#e2493b" '.$s.'/>
        <rect x="128" y="108" width="14" height="36" rx="6" fill="#e2493b" '.$s.'/>
        <path d="M44 112v26" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".5"/>',

    'home-appliances' => $shadow.'
        <circle cx="100" cy="82" r="50" fill="#dbeef3" '.$s.'/>
        <circle cx="100" cy="82" r="38" fill="#fff" '.$s.'/>
        <path d="M100 82c-6-20 4-30 14-30 4 14-2 24-14 30zM100 82c20-6 30 4 30 14-14 4-24-2-30-14zM100 82c6 20-4 30-14 30-4-14 2-24 14-30zM100 82c-20 6-30-4-30-14 14-4 24 2 30 14z" fill="#3fa2c4" '.$s.'/>
        <circle cx="100" cy="82" r="7" fill="#f4a51c" '.$s.'/>
        <path d="M94 132h12v24H94z" fill="#9fb7c0" '.$s.'/>
        <path d="M70 172c0-10 12-16 30-16s30 6 30 16z" fill="#3fa2c4" '.$s.'/>',

    'kitchen-appliances' => $shadow.'
        <path d="M70 40h60l-8 80H78z" fill="#e6f4f1" fill-opacity=".9" '.$s.'/>
        <path d="M74 78h52l-4 42H78z" fill="#e2493b" '.$s.'/>
        <path d="M76 94c10-4 20 4 30 0s14 2 18 0" '.$t.' stroke="#fff"/>
        <rect x="64" y="30" width="72" height="12" rx="5" fill="#3a3f46" '.$s.'/>
        <path d="M130 52h10c8 0 10 6 10 12v20c0 6-4 10-10 10h-14" fill="none" '.$s.'/>
        <path d="M70 120h60l8 40H62z" fill="#9aa5ad" '.$s.'/>
        <circle cx="100" cy="142" r="8" fill="#fff" '.$s.'/>
        <path d="M84 50v52" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".7"/>',

    'healthcare' => $shadow.'
        <rect x="42" y="66" width="116" height="90" rx="12" fill="#e2493b" '.$s.'/>
        <path d="M80 66V54c0-6 4-10 10-10h20c6 0 10 4 10 10v12" fill="none" '.$s.'/>
        <rect x="42" y="66" width="116" height="20" rx="8" fill="#c63a2d" '.$s.'/>
        <path d="M92 98h16v14h14v16h-14v14H92v-14H78v-16h14z" fill="#fff" '.$s.'/>',

    'toys' => $shadow.'
        <circle cx="70" cy="52" r="16" fill="#b9773d" '.$s.'/>
        <circle cx="130" cy="52" r="16" fill="#b9773d" '.$s.'/>
        <circle cx="70" cy="52" r="7" fill="#f2c7a0"/>
        <circle cx="130" cy="52" r="7" fill="#f2c7a0"/>
        <circle cx="100" cy="80" r="36" fill="#c9874b" '.$s.'/>
        <ellipse cx="100" cy="92" rx="16" ry="12" fill="#f2c7a0" '.$s.'/>
        <circle cx="86" cy="74" r="4" fill="'.$o.'"/><circle cx="114" cy="74" r="4" fill="'.$o.'"/>
        <ellipse cx="100" cy="88" rx="5" ry="4" fill="'.$o.'"/>
        <path d="M94 98c4 4 8 4 12 0" '.$t.'/>
        <ellipse cx="100" cy="142" rx="38" ry="30" fill="#c9874b" '.$s.'/>
        <ellipse cx="100" cy="146" rx="20" ry="18" fill="#f2c7a0" '.$s.'/>
        <circle cx="64" cy="122" r="12" fill="#c9874b" '.$s.'/><circle cx="136" cy="122" r="12" fill="#c9874b" '.$s.'/>
        <path d="M88 110l12 8 12-8-12-6z" fill="#e2493b" '.$s.'/>',

    'hygiene' => $shadow.'
        <path d="M88 26h24v16H88z" fill="#3fa2c4" '.$s.'/>
        <path d="M100 26V16h26" fill="none" '.$s.'/>
        <path d="M84 42h32l6 18H78z" fill="#9fd3e3" '.$s.'/>
        <rect x="64" y="58" width="72" height="104" rx="18" fill="#dff1f6" '.$s.'/>
        <rect x="74" y="88" width="52" height="42" rx="6" fill="#3fa2c4" '.$s.'/>
        <path d="M100 96c-8 10-10 14-10 18a10 10 0 0 0 20 0c0-4-2-8-10-18z" fill="#fff" '.$s.'/>
        <circle cx="146" cy="70" r="8" fill="#fff" '.$s.'/><circle cx="156" cy="50" r="5" fill="#fff" '.$s.'/>',

    'pet-care' => $shadow.'
        <path d="M44 138h112l-10 30H54z" fill="#e2493b" '.$s.'/>
        <ellipse cx="100" cy="138" rx="56" ry="10" fill="#c9874b" '.$s.'/>
        <circle cx="82" cy="134" r="6" fill="#8a5a2b" '.$s.'/><circle cx="100" cy="132" r="6" fill="#8a5a2b" '.$s.'/><circle cx="118" cy="134" r="6" fill="#8a5a2b" '.$s.'/>
        <ellipse cx="100" cy="88" rx="22" ry="18" fill="#f4a51c" '.$s.'/>
        <ellipse cx="68" cy="62" rx="10" ry="13" fill="#f4a51c" '.$s.'/>
        <ellipse cx="90" cy="44" rx="10" ry="13" fill="#f4a51c" '.$s.'/>
        <ellipse cx="112" cy="44" rx="10" ry="13" fill="#f4a51c" '.$s.'/>
        <ellipse cx="134" cy="62" rx="10" ry="13" fill="#f4a51c" '.$s.'/>',

    'color-cosmetics' => $shadow.'
        <rect x="58" y="96" width="34" height="66" rx="6" fill="#3a3f46" '.$s.'/>
        <rect x="62" y="78" width="26" height="22" rx="4" fill="#d6a85a" '.$s.'/>
        <path d="M64 78V56c0-6 10-16 22-18v40z" fill="#c8243c" '.$s.'/>
        <path d="M68 112v34" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".4"/>
        <rect x="104" y="112" width="52" height="50" rx="10" fill="#f6d5d8" '.$s.'/>
        <circle cx="130" cy="137" r="16" fill="#e8909c" '.$s.'/>
        <path d="M122 132c4-4 10-4 14 0" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round"/>
        <path d="M118 40l26 60" '.$s.' fill="none"/>
        <path d="M110 30c4-6 14-6 18 0l-6 16h-6z" fill="#e8909c" '.$s.'/>',

    'tools' => $shadow.'
        <path d="M60 156l58-58" stroke="'.$o.'" stroke-width="16" stroke-linecap="round"/>
        <path d="M60 156l58-58" stroke="#9aa5ad" stroke-width="9" stroke-linecap="round"/>
        <path d="M118 98c-8-16 0-34 18-38l-8 16 10 10 16-8c-4 18-22 26-38 20z" fill="#9aa5ad" '.$s.'/>
        <path d="M58 42l70 70" stroke="'.$o.'" stroke-width="14" stroke-linecap="round"/>
        <path d="M58 42l70 70" stroke="#f4a51c" stroke-width="7" stroke-linecap="round"/>
        <path d="M120 104l26 26-10 10-26-26z" fill="#3a3f46" '.$s.'/>',

    'computer-accessories' => $shadow.'
        <rect x="32" y="104" width="104" height="44" rx="8" fill="#e8ecef" '.$s.'/>
        <g fill="#fff" stroke="'.$o.'" stroke-width="2">
            <rect x="40" y="112" width="12" height="10" rx="2"/><rect x="56" y="112" width="12" height="10" rx="2"/><rect x="72" y="112" width="12" height="10" rx="2"/><rect x="88" y="112" width="12" height="10" rx="2"/><rect x="104" y="112" width="12" height="10" rx="2"/><rect x="120" y="112" width="10" height="10" rx="2"/>
            <rect x="40" y="128" width="16" height="10" rx="2"/><rect x="60" y="128" width="46" height="10" rx="2"/><rect x="110" y="128" width="20" height="10" rx="2"/>
        </g>
        <path d="M150 60c0-10 16-10 16 0v20" fill="none" '.$s.'/>
        <rect x="142" y="78" width="32" height="50" rx="16" fill="#3fa2c4" '.$s.'/>
        <path d="M158 80v16" '.$t.' stroke="#fff"/>',

    'life-style' => $shadow.'
        <path d="M64 70c0-22 72-22 72 0" fill="none" '.$s.' stroke-width="8"/>
        <path d="M64 70c0-22 72-22 72 0" fill="none" stroke="#8a4b2a" stroke-width="3"/>
        <path d="M40 70h120l-8 92H48z" fill="#c9874b" '.$s.'/>
        <path d="M40 70h120v22H40z" fill="#8a4b2a" '.$s.'/>
        <rect x="88" y="86" width="24" height="14" rx="3" fill="#f4c542" '.$s.'/>
        <path d="M58 112v38" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".35"/>',

    'daily-grocery' => $shadow.'
        <path d="M58 64c-4 30-8 60-6 94h96c2-34-2-64-6-94z" fill="#a8774a" '.$s.'/>
        <path d="M54 64c14 8 78 8 92 0l-6-14H60z" fill="#8a5a2b" '.$s.'/>
        <path d="M70 56c8-18 52-18 60 0" fill="#fffaf0" '.$s.'/>
        <path d="M84 50l4-6M100 46v-6M114 50l-2-6" '.$t.'/>
        <path d="M72 100h56M70 122h60M72 142h56" stroke="'.$o.'" stroke-width="2" stroke-dasharray="4 6" fill="none"/>
        <path d="M150 168c-2-30 4-60 20-80" '.$t.' stroke="#c9a14a" stroke-width="3"/>
        <path d="M166 92c-6 2-10 8-8 14M170 86c2 6 8 8 12 6M162 104c-6 0-10 6-8 12" '.$t.' stroke="#c9a14a"/>',

    'stationary' => $shadow.'
        <rect x="46" y="44" width="78" height="114" rx="6" fill="#3fa2c4" '.$s.'/>
        <rect x="58" y="44" width="66" height="114" rx="4" fill="#fffaf0" '.$s.'/>
        <path d="M70 70h42M70 86h42M70 102h42M70 118h30" '.$t.'/>
        <path d="M46 60h-6M46 80h-6M46 100h-6M46 120h-6M46 140h-6" '.$t.'/>
        <path d="M150 40l14 8-46 92-14-8z" fill="#f4c542" '.$s.'/>
        <path d="M104 132l14 8-14 14z" fill="#f2c7a0" '.$s.'/>
        <path d="M150 40l14 8 4-8-14-8z" fill="#e8909c" '.$s.'/>',

    'books' => $shadow.'
        <rect x="46" y="134" width="108" height="24" rx="4" fill="#e2493b" '.$s.'/>
        <rect x="54" y="110" width="96" height="24" rx="4" fill="#3fa2c4" '.$s.'/>
        <rect x="42" y="86" width="104" height="24" rx="4" fill="#f4a51c" '.$s.'/>
        <path d="M60 142h70M68 118h60M56 94h70" '.$t.' stroke="#fff"/>
        <path d="M84 86c-10-26 6-46 30-44-10 10-14 24-6 44" fill="#2fae63" '.$s.'/>
        <path d="M100 54c-2 10-2 20 2 30" '.$t.'/>',

    'electrical-electronics' => $shadow.'
        <path d="M100 26c-28 0-46 20-46 44 0 18 10 28 18 38 6 8 6 14 6 22h44c0-8 0-14 6-22 8-10 18-20 18-38 0-24-18-44-46-44z" fill="#ffe08a" '.$s.'/>
        <path d="M90 130V96l10-12 10 12v34" '.$t.'/>
        <rect x="78" y="130" width="44" height="12" rx="3" fill="#9aa5ad" '.$s.'/>
        <rect x="80" y="142" width="40" height="12" rx="3" fill="#9aa5ad" '.$s.'/>
        <path d="M88 154h24l-6 10h-12z" fill="#3a3f46" '.$s.'/>
        <path d="M76 56c4-10 12-16 22-18" stroke="#fff" stroke-width="4" fill="none" stroke-linecap="round"/>
        <path d="M40 40l-10-8M160 40l10-8M30 76H18M170 76h12" '.$t.' stroke-width="3"/>',

    'sexual-wellbeing' => $shadow.'
        <path d="M100 160c-40-26-62-50-62-78 0-18 14-32 32-32 12 0 22 6 30 18 8-12 18-18 30-18 18 0 32 14 32 32 0 28-22 52-62 78z" fill="#e8909c" '.$s.'/>
        <path d="M100 136c-24-18-36-34-36-50" '.$t.' stroke="#fff" stroke-width="3"/>
        <path d="M100 62v74" stroke="'.$o.'" stroke-width="2" fill="none"/>
        <path d="M100 96c-16-6-24-18-22-32 14 2 22 14 22 32zM100 96c16-6 24-18 22-32-14 2-22 14-22 32z" fill="#2fae63" '.$s.'/>',

    'food-supplement' => $shadow.'
        <rect x="70" y="34" width="60" height="22" rx="6" fill="#e2493b" '.$s.'/>
        <path d="M64 56h72v100c0 6-4 10-10 10H74c-6 0-10-4-10-10z" fill="#fffaf0" '.$s.'/>
        <rect x="64" y="84" width="72" height="44" fill="#2fae63" '.$s.'/>
        <path d="M84 98h32M84 112h20" '.$t.' stroke="#fff"/>
        <g transform="rotate(-30 150 140)"><rect x="132" y="130" width="40" height="18" rx="9" fill="#f4a51c" '.$s.'/><path d="M152 130v18" '.$t.'/></g>
        <circle cx="46" cy="150" r="10" fill="#f6f0e6" '.$s.'/>',

    'baby-care' => $shadow.'
        <path d="M86 28h28l-4 18H90z" fill="#e8909c" '.$s.'/>
        <rect x="80" y="44" width="40" height="12" rx="4" fill="#f4c542" '.$s.'/>
        <path d="M76 56h48v94c0 8-6 14-14 14H90c-8 0-14-6-14-14z" fill="#e6f4f8" '.$s.'/>
        <path d="M76 98h48v52c0 8-6 14-14 14H90c-8 0-14-6-14-14z" fill="#fffaf0" '.$s.'/>
        <path d="M84 80h10M84 96h10M84 112h10M84 128h10" '.$t.'/>
        <path d="M136 120c14 0 22 10 22 22s-10 20-22 20-20-8-20-20" fill="#f4a51c" '.$s.'/>
        <circle cx="132" cy="140" r="3" fill="'.$o.'"/>',

    'pahari-products' => $shadow.'
        <path d="M20 150l46-74 24 34 28-50 62 90z" fill="#7fb069" '.$s.'/>
        <path d="M118 60l14 22-10-4-8 8-6-10z" fill="#fff" '.$s.'/>
        <path d="M66 76l10 14-8-2-6 6z" fill="#fff" '.$s.'/>
        <path d="M54 118c4 30 16 44 46 44s42-14 46-44z" fill="#d6a85a" '.$s.'/>
        <path d="M60 128h80M64 142h72" '.$t.'/>
        <path d="M70 118v40M90 120v42M110 120v42M130 118v40" stroke="'.$o.'" stroke-width="1.6" fill="none"/>
        <circle cx="156" cy="40" r="14" fill="#f4c542" '.$s.'/>',

    'crockeries' => $shadow.'
        <path d="M52 92h96v18c0 30-20 50-48 50s-48-20-48-50z" fill="#fffaf0" '.$s.'/>
        <path d="M148 104c18 0 24 10 22 20s-12 16-26 14" fill="none" '.$s.'/>
        <path d="M56 110c20 6 68 6 88 0" '.$t.' stroke="#3fa2c4" stroke-width="3"/>
        <path d="M60 126c4 16 18 26 40 26" '.$t.' stroke="#3fa2c4" stroke-width="3"/>
        <ellipse cx="100" cy="92" rx="48" ry="8" fill="#e8dcc8" '.$s.'/>
        <path d="M84 70c-6-8 6-14 0-24M104 70c-6-8 6-14 0-24M122 70c-6-8 6-14 0-24" '.$t.' stroke="#9aa5ad" stroke-width="3"/>',

    'restaurant' => $shadow.'
        <ellipse cx="100" cy="140" rx="70" ry="22" fill="#fffaf0" '.$s.'/>
        <ellipse cx="100" cy="136" rx="52" ry="14" fill="#e8dcc8" '.$s.'/>
        <path d="M52 132c4-34 26-56 48-56s44 22 48 56c-16 10-80 10-96 0z" fill="#f4c542" '.$s.'/>
        <g fill="#fffaf0" stroke="'.$o.'" stroke-width="1.6"><ellipse cx="80" cy="108" rx="5" ry="3"/><ellipse cx="100" cy="98" rx="5" ry="3"/><ellipse cx="118" cy="110" rx="5" ry="3"/><ellipse cx="92" cy="122" rx="5" ry="3"/><ellipse cx="112" cy="124" rx="5" ry="3"/></g>
        <path d="M78 94c6-4 10 2 16-2M106 116c6-4 10 2 16-2" '.$t.' stroke="#e2493b" stroke-width="3"/>
        <ellipse cx="100" cy="84" rx="12" ry="9" fill="#a8582a" '.$s.'/>
        <path d="M84 54c-6-8 6-14 0-22M104 54c-6-8 6-14 0-22M122 54c-6-8 6-14 0-22" '.$t.' stroke="#9aa5ad" stroke-width="3"/>',

    'fish-meat' => $shadow.'
        <path d="M28 100c22-30 62-40 98-26 14 6 26 16 34 26-8 10-20 20-34 26-36 14-76 4-98-26z" fill="#b8c7d0" '.$s.'/>
        <path d="M160 100l18-22c4 16 4 28 0 44z" fill="#9aabb6" '.$s.'/>
        <path d="M70 76c10 8 14 18 14 24s-4 16-14 24" '.$t.'/>
        <path d="M94 86c8 6 8 22 0 28M112 88c6 6 6 18 0 24M128 90c4 4 4 16 0 20" '.$t.' stroke="#7a8c97"/>
        <circle cx="50" cy="94" r="6" fill="#fff" '.$s.'/><circle cx="50" cy="94" r="2.5" fill="'.$o.'"/>
        <path d="M60 116c-6 2-12 2-16 0" '.$t.'/>
        <path d="M96 76c10-12 24-16 36-12-6 4-10 8-12 14" fill="#9aabb6" '.$s.'/>',

    'imported-products' => $shadow.'
        <circle cx="74" cy="78" r="44" fill="#9fd3e3" '.$s.'/>
        <path d="M44 62c10 4 14 14 12 22 6 6 2 16 10 20 2-10 12-12 12-20s-10-10-6-18c4-6-2-12-8-12-8 0-14 4-20 8zM92 44c-2 8 6 12 2 20 8 2 12-6 18-2-2-10-10-16-20-18z" fill="#7fb069" '.$s.'/>
        <path d="M30 78h88M74 34c-16 14-16 74 0 88M74 34c16 14 16 74 0 88" '.$t.' stroke-width="1.6"/>
        <path d="M104 104l32-16 32 16v40l-32 18-32-18z" fill="#d6a85a" '.$s.'/>
        <path d="M104 104l32 16 32-16M136 120v42" fill="none" '.$s.'/>
        <path d="M118 96l32 16v12" '.$t.' stroke-width="3"/>',
];
