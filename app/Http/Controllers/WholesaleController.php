<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Support\WholesaleCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WholesaleController extends Controller
{
    public function index(Request $request)
    {
        return view('site.wholesale', [
            'page' => Page::where('slug', 'wholesale')->first(),
            'products' => Product::wholesale()->orderBy('sort_order')->latest('id')->get(),
            'totals' => WholesaleCart::totals($request->get('area', 'inside') === 'outside' ? 'outside' : 'inside'),
        ]);
    }

    public function addItem(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'qty' => 'nullable|integer|min:1|max:100000',
        ]);
        $product = Product::wholesale()->find($data['product_id']);
        if (! $product || $product->stock < $product->wholesale_min_qty) {
            $msg = ! $product ? 'This product is not available for wholesale.' : $product->name.' is out of wholesale stock.';

            return $request->expectsJson() ? $this->state($msg) : back()->with('w_error', $msg);
        }
        WholesaleCart::add($product, (int) ($data['qty'] ?? $product->wholesale_min_qty));
        $msg = $product->name.' added to your wholesale order.';

        return $request->expectsJson() ? $this->state($msg) : back()->with('w_success', $msg)->withFragment('wcart');
    }

    public function updateItem(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|integer', 'qty' => 'required|integer|min:0|max:100000']);
        WholesaleCart::set((int) $data['product_id'], (int) $data['qty']);

        return $request->expectsJson() ? $this->state('Order updated.') : back()->withFragment('wcart');
    }

    public function removeItem(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|integer']);
        WholesaleCart::remove((int) $data['product_id']);

        return $request->expectsJson() ? $this->state('Item removed.') : back()->withFragment('wcart');
    }

    protected function state(?string $message = null)
    {
        $totals = WholesaleCart::totals();

        return response()->json([
            'html' => view('site.partials.wholesale-cart', compact('totals'))->render(),
            'count' => WholesaleCart::count(),
            'message' => $message,
        ]);
    }

    public function placeOrder(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'business' => 'nullable|string|max:160',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:160',
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:80',
            'area' => 'required|in:inside,outside',
            'note' => 'nullable|string|max:1000',
        ]);

        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Please enter a valid Bangladeshi mobile number, for example 01712345678.']);
        }

        $order = DB::transaction(function () use ($data, $phone, $request) {
            $totals = WholesaleCart::totals($data['area']);
            if ($totals['lines']->isEmpty()) {
                return null;
            }

            $products = Product::whereIn('id', $totals['lines']->pluck('product.id'))->lockForUpdate()->get()->keyBy('id');
            foreach ($totals['lines'] as $line) {
                $p = $products->get($line->product->id);
                if (! $p || ! $p->is_wholesale) {
                    throw ValidationException::withMessages(['wcart' => $line->product->name.' is no longer available for wholesale.']);
                }
                if ($line->qty < $p->wholesale_min_qty) {
                    throw ValidationException::withMessages(['wcart' => $p->name.' needs a minimum of '.$p->wholesale_min_qty.' units.']);
                }
                if ($p->stock < $line->qty) {
                    throw ValidationException::withMessages(['wcart' => $p->name.' only has '.max($p->stock, 0).' in stock.']);
                }
            }

            $note = trim(($data['business'] ? 'Business: '.$data['business']."\n" : '').($data['note'] ?? ''));
            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'customer_id' => $request->user('customer')?->id,
                'customer_name' => clean_dashes($data['customer_name']),
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'address' => clean_dashes($data['address']),
                'city' => $data['city'] ?? null,
                'area' => $data['area'],
                'note' => $note ?: null,
                'subtotal' => $totals['subtotal'],
                'shipping' => $totals['shipping'],
                'discount' => 0,
                'total' => $totals['total'],
                'is_wholesale' => true,
                'payment_method' => 'cod',
                'status' => 'pending',
                'ip' => $request->ip(),
            ]);

            foreach ($totals['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'name' => $line->product->name,
                    'sku' => $line->product->sku,
                    'image' => $line->product->image,
                    'variant' => 'Wholesale ('.$line->qty.' units)',
                    'price' => $line->price,
                    'qty' => $line->qty,
                    'total' => $line->total,
                ]);
                $products[$line->product->id]->decrement('stock', $line->qty, ['sold' => DB::raw('sold + '.(int) $line->qty)]);
            }
            $order->histories()->create(['status' => 'pending', 'note' => 'Wholesale order placed on the website.']);

            return $order;
        });

        if (! $order) {
            return back()->with('w_error', 'Your wholesale order is empty.');
        }

        WholesaleCart::clear();

        return redirect()->route('order.complete', $order->order_number);
    }
}
