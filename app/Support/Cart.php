<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Session cart. Lines are keyed "productId|colour|variant" and store only the
 * quantity; prices and stock are always read fresh from the database.
 */
class Cart
{
    protected const KEY = 'cart';

    public static function raw(): array
    {
        return session(self::KEY, []);
    }

    public static function key(int $productId, ?string $color, ?string $variant): string
    {
        return $productId.'|'.str_replace('|', '/', $color ?? '').'|'.str_replace('|', '/', $variant ?? '');
    }

    public static function add(Product $product, int $qty, ?string $color, ?string $variant): void
    {
        $cart = self::raw();
        $key = self::key($product->id, $color, $variant);
        $cart[$key] = min(($cart[$key] ?? 0) + $qty, max($product->stock, 0), 20);
        if ($cart[$key] <= 0) {
            unset($cart[$key]);
        }
        session([self::KEY => $cart]);
    }

    public static function set(string $key, int $qty): void
    {
        $cart = self::raw();
        if (! isset($cart[$key])) {
            return;
        }
        if ($qty <= 0) {
            unset($cart[$key]);
        } else {
            $productId = (int) explode('|', $key)[0];
            $stock = (int) Product::whereKey($productId)->value('stock');
            $cart[$key] = min($qty, max($stock, 0), 20);
            if ($cart[$key] <= 0) {
                unset($cart[$key]);
            }
        }
        session([self::KEY => $cart]);
    }

    public static function remove(string $key): void
    {
        $cart = self::raw();
        unset($cart[$key]);
        session([self::KEY => $cart]);
    }

    public static function clear(): void
    {
        session()->forget([self::KEY, 'coupon']);
    }

    public static function count(): int
    {
        return (int) array_sum(self::raw());
    }

    /** Cart lines with live product data. Lines for removed or inactive products are dropped. */
    public static function lines(): Collection
    {
        $raw = self::raw();
        if (! $raw) {
            return collect();
        }
        $ids = collect(array_keys($raw))->map(fn ($k) => (int) explode('|', $k)[0])->unique();
        $products = Product::active()->whereIn('id', $ids)->get()->keyBy('id');

        $lines = collect();
        foreach ($raw as $key => $qty) {
            [$id, $color, $variant] = array_pad(explode('|', $key), 3, '');
            $product = $products->get((int) $id);
            if (! $product) {
                continue;
            }
            // A variant that was renamed or removed in the admin drops the line.
            if ($variant !== '' && ! $product->variant($variant)) {
                continue;
            }
            $price = $product->priceFor($variant ?: null);
            $lines->push((object) [
                'key' => $key,
                'product' => $product,
                'color' => $color ?: null,
                'variant' => $variant ?: null,
                'options' => collect([$variant, $color])->filter()->implode(' / '),
                'qty' => (int) $qty,
                'price' => $price,
                'mrp' => $product->mrpFor($variant ?: null),
                'total' => $price * $qty,
                'enough_stock' => $product->stock >= $qty,
            ]);
        }
        return $lines;
    }

    public static function shippingFee(string $area, float $subtotal): float
    {
        $free = (float) setting('free_shipping_min', 0);
        if ($free > 0 && $subtotal >= $free) {
            return 0;
        }
        return (float) ($area === 'outside'
            ? setting('shipping_outside_dhaka', 130)
            : setting('shipping_inside_dhaka', 70));
    }

    /** Totals for the current cart, optional area and the coupon held in the session. */
    public static function totals(string $area = 'inside'): array
    {
        $lines = self::lines();
        $count = (int) $lines->sum('qty');
        $subtotal = (float) $lines->sum('total');

        $tier = self::tierFor($count);
        $bulk = $tier['current'] ? round($subtotal * $tier['current']['percent'] / 100, 2) : 0;
        $afterBulk = $subtotal - $bulk;

        $coupon = Coupon::findCode(session('coupon'));
        $discount = 0;
        $couponError = null;
        if ($coupon) {
            $couponError = $coupon->problem($afterBulk);
            $discount = $couponError ? 0 : $coupon->discountFor($afterBulk);
        }
        $shipping = $lines->isEmpty() ? 0 : self::shippingFee($area, $afterBulk - $discount);

        return [
            'lines' => $lines,
            'count' => $count,
            'subtotal' => $subtotal,
            'bulk_discount' => $bulk,
            'tier' => $tier,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => max($afterBulk - $discount + $shipping, 0),
            'coupon' => $coupon && ! $couponError ? $coupon : null,
            'coupon_error' => $couponError,
        ];
    }

    /**
     * "Buy more, save more" tiers from settings, one per line as "items:percent",
     * for example "5:3" and "10:5". Sorted by quantity.
     */
    public static function tiers(): array
    {
        if (setting('bulk_discount_enabled') !== '1') {
            return [];
        }
        $tiers = [];
        foreach (preg_split('/\r\n|\r|\n|,/', (string) setting('bulk_discount_tiers')) as $line) {
            if (preg_match('/^\s*(\d+)\s*:\s*(\d+(?:\.\d+)?)\s*$/', $line, $m) && (int) $m[1] > 1 && (float) $m[2] > 0) {
                $tiers[(int) $m[1]] = min((float) $m[2], 90);
            }
        }
        ksort($tiers);
        return $tiers;
    }

    /** Active tier for a quantity plus the next tier to unlock. */
    public static function tierFor(int $qty): array
    {
        $current = null;
        $next = null;
        foreach (self::tiers() as $min => $pct) {
            if ($qty >= $min) {
                $current = ['min' => $min, 'percent' => $pct];
            } elseif (! $next) {
                $next = ['min' => $min, 'percent' => $pct, 'need' => $min - $qty];
            }
        }
        return ['current' => $current, 'next' => $next];
    }
}
