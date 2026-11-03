<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Separate session cart for wholesale orders. Lines are keyed by product id and
 * store only the quantity; the wholesale price and stock are read fresh. A line
 * is never below the product's minimum wholesale quantity.
 */
class WholesaleCart
{
    protected const KEY = 'wcart';

    public static function raw(): array
    {
        return session(self::KEY, []);
    }

    public static function add(Product $product, int $qty): void
    {
        if (! $product->is_wholesale) {
            return;
        }
        $cart = self::raw();
        $min = $product->wholesale_min_qty;
        $want = ($cart[$product->id] ?? 0) + max($qty, $min);
        $cart[$product->id] = (int) min(max($want, $min), max($product->stock, 0));
        if ($cart[$product->id] <= 0) {
            unset($cart[$product->id]);
        }
        session([self::KEY => $cart]);
    }

    public static function set(int $productId, int $qty): void
    {
        $cart = self::raw();
        if (! isset($cart[$productId])) {
            return;
        }
        $product = Product::find($productId);
        if (! $product || ! $product->is_wholesale || $qty <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = (int) min(max($qty, $product->wholesale_min_qty), max($product->stock, 0));
        }
        session([self::KEY => $cart]);
    }

    public static function remove(int $productId): void
    {
        $cart = self::raw();
        unset($cart[$productId]);
        session([self::KEY => $cart]);
    }

    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    public static function count(): int
    {
        return (int) array_sum(self::raw());
    }

    public static function lines(): Collection
    {
        $raw = self::raw();
        if (! $raw) {
            return collect();
        }
        $products = Product::wholesale()->whereIn('id', array_keys($raw))->get()->keyBy('id');
        $lines = collect();
        foreach ($raw as $id => $qty) {
            $product = $products->get((int) $id);
            if (! $product) {
                continue;
            }
            $price = (float) $product->wholesale_price;
            $lines->push((object) [
                'product' => $product,
                'qty' => (int) $qty,
                'min' => $product->wholesale_min_qty,
                'price' => $price,
                'total' => $price * (int) $qty,
                'enough_stock' => $product->stock >= (int) $qty,
            ]);
        }
        return $lines;
    }

    public static function totals(string $area = 'inside'): array
    {
        $lines = self::lines();
        $subtotal = (float) $lines->sum('total');
        $shipping = $lines->isEmpty() ? 0 : Cart::shippingFee($area, $subtotal);

        return [
            'lines' => $lines,
            'count' => (int) $lines->sum('qty'),
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => max($subtotal + $shipping, 0),
        ];
    }
}
