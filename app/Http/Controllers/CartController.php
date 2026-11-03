<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        return view('site.cart', Cart::totals());
    }

    /** Slide-out cart drawer markup (loaded with fetch). */
    public function drawer()
    {
        $totals = Cart::totals();
        $inCart = $totals['lines']->pluck('product.id')->unique();
        $catIds = $totals['lines']->pluck('product.category_id')->filter()->unique();
        // "You may also like": same categories first, then best sellers. Colour items need a choice, so skip them.
        $suggest = Product::active()->where('stock', '>', 0)->whereNotIn('id', $inCart)
            ->where(fn ($q) => $q->whereNull('colors')->orWhereJsonLength('colors', '<=', 1))
            ->when($catIds->isNotEmpty(), fn ($q) => $q->orderByRaw('category_id IN ('.$catIds->map(fn ($i) => (int) $i)->implode(',').') desc'))
            ->orderByDesc('sold')->take(8)->get();
        return response()->json([
            'html' => view('site.partials.cart-drawer', $totals + ['suggest' => $suggest])->render(),
            'count' => Cart::count(),
            'total' => money($totals['subtotal'] - $totals['bulk_discount']),
            'lines' => (object) Cart::raw(),
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'qty' => 'nullable|integer|min:1|max:20',
            'color' => 'nullable|string|max:60',
            'variant' => 'nullable|string|max:60',
        ]);
        $product = Product::active()->findOrFail($data['product_id']);

        $error = null;
        $colors = collect($product->color_options)->pluck('name');
        $variants = collect($product->variant_options)->pluck('label');
        $color = $data['color'] ?? null;
        $variant = $data['variant'] ?? null;
        if ($variants->isNotEmpty() && ! $variants->contains($variant)) {
            // Quick add from a card picks the first option.
            $variant = $variants->first();
        }
        if ($variants->isEmpty()) {
            $variant = null;
        }
        if ($colors->isNotEmpty() && ! $colors->contains($color)) {
            $color = $colors->count() === 1 ? $colors->first() : null;
            $error = $color ? null : 'Please choose a colour.';
        }
        if (! $error && $product->stock <= 0) {
            $error = 'Sorry, this item is out of stock.';
        }

        if ($error) {
            return $request->expectsJson()
                ? response()->json(['message' => $error], 422)
                : back()->with('error', $error);
        }

        Cart::add($product, (int) ($data['qty'] ?? 1), $color, $variant);

        if ($request->boolean('buy_now')) {
            return $request->expectsJson()
                ? response()->json(['redirect' => route('checkout')])
                : redirect()->route('checkout');
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Added to your cart.'] + $this->state())
            : redirect()->route('cart')->with('success', 'Added to your cart.');
    }

    public function update(Request $request)
    {
        $data = $request->validate(['key' => 'required|string|max:120', 'qty' => 'required|integer|min:0|max:20']);
        Cart::set($data['key'], (int) $data['qty']);
        return $request->expectsJson() ? response()->json($this->state()) : back();
    }

    public function remove(Request $request)
    {
        $data = $request->validate(['key' => 'required|string|max:120']);
        Cart::remove($data['key']);
        return $request->expectsJson() ? response()->json($this->state()) : back()->with('success', 'Item removed.');
    }

    /** Cart state sent with every AJAX response so cards, header and drawer stay in sync. */
    protected function state(): array
    {
        $totals = Cart::totals();
        return [
            'count' => Cart::count(),
            'total' => money($totals['subtotal'] - $totals['bulk_discount']),
            'lines' => (object) Cart::raw(),
            'line_totals' => (object) $totals['lines']->mapWithKeys(fn ($l) => [$l->key => money($l->total)])->all(),
            'summary' => [
                'subtotal' => money($totals['subtotal']),
                'bulk' => $totals['bulk_discount'] > 0 ? '- '.money($totals['bulk_discount']) : null,
                'discount' => $totals['discount'] > 0 ? '- '.money($totals['discount']) : null,
                'total' => money($totals['subtotal'] - $totals['bulk_discount'] - $totals['discount']),
            ],
        ];
    }

    public function coupon(Request $request)
    {
        if ($request->boolean('remove')) {
            session()->forget('coupon');
            return $request->expectsJson()
                ? response()->json(['message' => 'Coupon removed.', 'code' => null] + $this->couponState())
                : back()->with('success', 'Coupon removed.');
        }
        $data = $request->validate(['code' => 'required|string|max:40']);
        $coupon = Coupon::findCode($data['code']);
        $subtotal = (float) Cart::lines()->sum('total');
        $problem = $coupon ? $coupon->problem($subtotal) : 'This coupon code is not valid.';
        if ($problem) {
            return $request->expectsJson()
                ? response()->json(['message' => $problem], 422)
                : back()->with('coupon_error', $problem)->withInput();
        }
        session(['coupon' => $coupon->code]);
        return $request->expectsJson()
            ? response()->json(['message' => 'Coupon '.$coupon->code.' applied.', 'code' => $coupon->code] + $this->couponState())
            : back()->with('success', 'Coupon '.$coupon->code.' applied.');
    }

    /** Numbers the checkout needs to recalculate after a coupon change. */
    protected function couponState(): array
    {
        $t = Cart::totals();
        return ['discount_raw' => (float) $t['discount'], 'discount' => money($t['discount'])] + $this->state();
    }
}
