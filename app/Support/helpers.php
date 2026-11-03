<?php

use App\Models\Setting;
use App\Support\Icon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

if (! function_exists('setting')) {
    /** Read a site setting (cached). */
    function setting(string $key, $default = null)
    {
        static $all = null;
        if ($all === null || app()->runningUnitTests()) {
            try {
                $all = Cache::rememberForever('site_settings', fn () => Schema::hasTable('settings')
                    ? Setting::pluck('value', 'key')->toArray() : []);
            } catch (\Throwable $e) {
                $all = [];
            }
        }
        $value = $all[$key] ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }
}

if (! function_exists('media')) {
    /** Public URL for an uploaded file path, or null when empty. */
    function media(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        return preg_match('#^https?://#', $path) ? $path : asset($path);
    }
}

if (! function_exists('logo_url')) {
    function logo_url(): ?string
    {
        return media(setting('logo'));
    }
}

if (! function_exists('brand_logo')) {
    /** Logo URL; $light picks the version made for dark backgrounds when one is uploaded. */
    function brand_logo(bool $light = false): ?string
    {
        return ($light ? media(setting('logo_light')) : null) ?: logo_url();
    }
}

if (! function_exists('brand_logos')) {
    /** The client's logo artwork: main logo plus the optional second (Bangla) logo. */
    function brand_logos(): array
    {
        return array_values(array_filter([logo_url(), media(setting('logo_alt'))]));
    }
}

if (! function_exists('brand_logo_html')) {
    /**
     * Logo markup used everywhere. With two logos they sit on top of each other
     * and the second fades in and out (pure CSS, see .brand-swap).
     */
    function brand_logo_html(string $imgClass = '', string $alt = '', string $attrs = ''): string
    {
        $logos = brand_logos();
        if (! $logos) {
            return '';
        }
        $alt = e($alt);
        $imgs = collect($logos)->map(fn ($src, $i) => '<img src="'.e($src).'" alt="'.($i ? '' : $alt).'"'.($imgClass ? ' class="'.e($imgClass).'"' : '').($attrs ? ' '.$attrs : '').'>')->implode('');
        return count($logos) > 1 ? '<span class="brand-swap">'.$imgs.'</span>' : $imgs;
    }
}

if (! function_exists('brand_favicon')) {
    function brand_favicon(): ?string
    {
        return media(setting('favicon')) ?: logo_url();
    }
}

if (! function_exists('bdt')) {
    /** Admin panel alias of money(). */
    function bdt($amount): string
    {
        return money($amount);
    }
}

if (! function_exists('icon')) {
    /** Inline SVG icon markup. */
    function icon(?string $name, string $class = 'icon'): string
    {
        return Icon::svg($name ?: 'circle', $class);
    }
}

if (! function_exists('money')) {
    /** Format an amount in the store currency, for example "Tk 1,250" or "৳1,250". */
    function money($amount): string
    {
        $amount = (float) $amount;
        $decimals = floor($amount) == $amount ? 0 : 2;
        $symbol = setting('currency_symbol', 'Tk');
        // Letter symbols read better with a space ("Tk 1,250"); the taka sign sits tight ("৳1,250").
        $gap = preg_match('/^[A-Za-z.]+$/', $symbol) ? ' ' : '';
        return $symbol.$gap.number_format($amount, $decimals);
    }
}

if (! function_exists('color_hex')) {
    /** Best-guess swatch colour for a colour name. */
    function color_hex(?string $name): string
    {
        $map = [
            'black' => '#141414', 'navy' => '#1c2741', 'blue' => '#2b4c8c', 'red' => '#a3232b', 'white' => '#f4f4f2',
            'grey' => '#9aa0a6', 'gray' => '#9aa0a6', 'charcoal' => '#3a3d42', 'olive' => '#55603f', 'green' => '#3f5b3a',
            'khaki' => '#b9a77f', 'beige' => '#d8ccb4', 'cream' => '#ece3cf', 'stone' => '#cfc8bb', 'brown' => '#6b4a32',
            'maroon' => '#5e1a22', 'burgundy' => '#5e1a22', 'pink' => '#d9a3ad', 'yellow' => '#d6b443', 'orange' => '#c9672e',
            'sand' => '#d4c3a3', 'tan' => '#b8956a', 'teal' => '#2f6b6b', 'purple' => '#4b3567', 'silver' => '#c0c3c7',
        ];
        $name = strtolower((string) $name);
        foreach ($map as $k => $hex) {
            if (str_contains($name, $k)) {
                return $hex;
            }
        }
        return '#8a8f96';
    }
}

if (! function_exists('section_on')) {
    /** Home page section visibility toggle (on unless switched off in settings). */
    function section_on(string $key): bool
    {
        return (string) setting($key, '1') !== '0';
    }
}

if (! function_exists('dhaka_time')) {
    function dhaka_time($date, string $format = 'd M Y, h:i A'): string
    {
        return $date ? $date->copy()->timezone('Asia/Dhaka')->format($format) : '';
    }
}

if (! function_exists('clean_dashes')) {
    /** Replace em dashes in user-facing copy (team design rule). */
    function clean_dashes(?string $text): string
    {
        $text = (string) $text;
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        return str_replace([' — ', '—', ' – ', '–'], [', ', ', ', ' - ', '-'], $text);
    }
}

if (! function_exists('bd_phone')) {
    /** Normalise a Bangladeshi mobile number to 01XXXXXXXXX, or null when invalid. */
    function bd_phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }
        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }
}

if (! function_exists('accent')) {
    /** Escape a heading and turn *word* into a highlighted span. */
    function accent(?string $text): string
    {
        return preg_replace('/\*(.+?)\*/', '<em class="accent-word">$1</em>', e((string) $text));
    }
}

if (! function_exists('plain')) {
    /** Heading text without the *accent* markers, for titles and alt text. */
    function plain(?string $text): string
    {
        return str_replace('*', '', (string) $text);
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        return strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }
}
