<?php

namespace App\Http\Controllers;

use App\Http\Middleware\DeviceIdMiddleware;
use App\Models\Coupon;
use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $customer = $request->user('customer');
        $area = $request->old('area', $customer?->area ?: 'inside') === 'outside' ? 'outside' : 'inside';
        $totals = Cart::totals($area);
        if ($totals['lines']->isEmpty()) {
            return redirect()->route('cart');
        }
        return view('site.checkout', $totals + ['area' => $area, 'customer' => $customer]);
    }

    public function place(Request $request)
    {
        $methods = array_keys(Order::enabledPaymentMethods());
        $mobile = array_values(array_diff($methods, ['cod']));
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:160',
            'address' => 'required|string|max:500',
            'city' => 'nullable|string|max:80',
            'area' => 'required|in:inside,outside',
            'note' => 'nullable|string|max:1000',
            'payment_method' => 'required|in:'.implode(',', $methods),
            'transaction_id' => $mobile ? 'nullable|required_if:payment_method,'.implode(',', $mobile).'|string|max:40' : 'nullable',
            'sender_number' => $mobile ? 'nullable|required_if:payment_method,'.implode(',', $mobile).'|string|max:20' : 'nullable',
        ], [
            'transaction_id.required_if' => 'Please enter the transaction ID from your payment.',
            'sender_number.required_if' => 'Please enter the number you paid from.',
        ]);

        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Please enter a valid Bangladeshi mobile number, for example 01712345678.']);
        }
        $isMobile = in_array($data['payment_method'], $mobile, true);
        if ($isMobile && ! bd_phone($data['sender_number'] ?? '')) {
            throw ValidationException::withMessages(['sender_number' => 'Please enter the mobile number you paid from, for example 01712345678.']);
        }
        if (self::isDuplicate($phone)) {
            throw ValidationException::withMessages(['phone' => self::duplicateMessage()]);
        }

        $order = DB::transaction(function () use ($data, $phone, $request, $isMobile) {
            $totals = Cart::totals($data['area']);
            if ($totals['lines']->isEmpty()) {
                return null;
            }

            // Lock the rows so two customers cannot buy the last item at the same time.
            $products = Product::whereIn('id', $totals['lines']->pluck('product.id'))->lockForUpdate()->get()->keyBy('id');
            $needed = $totals['lines']->groupBy(fn ($l) => $l->product->id)->map(fn ($g) => $g->sum('qty'));
            foreach ($needed as $id => $qty) {
                $p = $products->get($id);
                if (! $p || $p->stock < $qty) {
                    throw ValidationException::withMessages(['cart' => ($p?->name ?? 'An item').' only has '.max($p?->stock ?? 0, 0).' left in stock. Please update your cart.']);
                }
            }

            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'customer_id' => $request->user('customer')?->id,
                'customer_name' => clean_dashes($data['customer_name']),
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'address' => clean_dashes($data['address']),
                'city' => $data['city'] ?? null,
                'area' => $data['area'],
                'note' => $data['note'] ?? null,
                'subtotal' => $totals['subtotal'],
                'shipping' => $totals['shipping'],
                'discount' => $totals['discount'],
                'bulk_discount' => $totals['bulk_discount'],
                'total' => $totals['total'],
                'coupon_code' => $totals['coupon']?->code,
                'payment_method' => $data['payment_method'],
                'transaction_id' => $isMobile ? strtoupper(trim($data['transaction_id'])) : null,
                'sender_number' => $isMobile ? bd_phone($data['sender_number']) : null,
                'status' => 'pending',
                'ip' => $request->ip(),
                'device_id' => DeviceIdMiddleware::id($request),
            ]);

            foreach ($totals['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'name' => $line->product->name,
                    'sku' => $line->product->sku,
                    'image' => $line->product->image,
                    'color' => $line->color,
                    'variant' => $line->variant,
                    'price' => $line->price,
                    'mrp' => $line->mrp,
                    'qty' => $line->qty,
                    'total' => $line->total,
                ]);
            }
            foreach ($needed as $id => $qty) {
                $products[$id]->decrement('stock', $qty, ['sold' => DB::raw('sold + '.(int) $qty)]);
            }
            if ($totals['coupon']) {
                Coupon::whereKey($totals['coupon']->id)->increment('used_count');
            }
            $order->histories()->create(['status' => 'pending', 'note' => 'Order placed on the website.']);

            return $order;
        });

        if (! $order) {
            return redirect()->route('cart');
        }

        Cart::clear();
        if ($id = session()->pull('incomplete_order_id')) {
            IncompleteOrder::whereKey($id)->delete();
        }
        session(['last_order' => $order->order_number]);

        Notifier::send('New order '.$order->order_number.' ('.money($order->total).')', [
            'Order' => $order->order_number,
            'Customer' => $order->customer_name,
            'Phone' => $order->phone,
            'Address' => $order->address.' ('.($order->area === 'outside' ? 'Outside Dhaka' : 'Inside Dhaka').')',
            'Payment' => $order->payment_label.($order->transaction_id ? ' TrxID '.$order->transaction_id.' from '.$order->sender_number : ''),
            'Items' => $order->items->map(fn ($i) => $i->qty.' x '.$i->name.trim(' '.$i->variant.' '.$i->color))->implode(', '),
            'Total' => money($order->total),
            'Admin link' => route('admin.orders.show', $order),
        ], $order->email);

        return redirect()->route('order.complete', $order->order_number);
    }

    /**
     * Abandoned checkout tracker: while the shopper types, keep one row per
     * session with their details and cart, so the call center can follow up.
     */
    public function capture(Request $request)
    {
        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return response()->json(['ok' => false]);
        }
        $data = [
            'name' => mb_substr(trim((string) $request->input('customer_name', '')), 0, 120) ?: null,
            'phone' => mb_substr(preg_replace('/[^\d+]/', '', (string) $request->input('phone', '')), 0, 20) ?: null,
            'address' => mb_substr(trim((string) $request->input('address', '')), 0, 500) ?: null,
            'cart' => $lines->map(fn ($l) => [
                'id' => $l->product->id,
                'name' => $l->product->name,
                'image' => $l->product->image,
                'variant' => $l->variant,
                'color' => $l->color,
                'price' => (float) $l->price,
                'qty' => (int) $l->qty,
            ])->values()->all(),
            'cart_total' => (float) $lines->sum('total'),
            'ip' => $request->ip(),
            'device_id' => DeviceIdMiddleware::id($request),
        ];
        if (! $data['name'] && ! $data['phone'] && ! $data['address']) {
            return response()->json(['ok' => false]);
        }

        $row = ($id = session('incomplete_order_id')) ? IncompleteOrder::find($id) : null;
        if ($row) {
            $row->update($data);
        } else {
            $row = IncompleteOrder::create($data);
            session(['incomplete_order_id' => $row->id]);
        }
        return response()->json(['ok' => true]);
    }

    /** Settings > Duplicate order: one order per phone inside the time window. */
    public static function isDuplicate(string $phone): bool
    {
        if (setting('duplicate_block_enabled') !== '1') {
            return false;
        }
        $window = max(1, (int) setting('duplicate_window_minutes', 60));
        return Order::where('phone', $phone)->where('created_at', '>=', now()->subMinutes($window))->exists();
    }

    public static function duplicateMessage(): string
    {
        $msg = setting('duplicate_block_message') ?: 'You placed an order with this number a short while ago. To change it or order again, please call us on {hotline}.';
        return str_replace('{hotline}', (string) setting('hotline', setting('phone', '')), $msg);
    }

    public function complete(string $number)
    {
        abort_unless(session('last_order') === $number, 404);
        $order = Order::where('order_number', $number)->with('items')->firstOrFail();
        return view('site.order-complete', compact('order'));
    }

    public function track(Request $request)
    {
        $order = null;
        $searched = false;
        if ($request->filled('order') && $request->filled('phone')) {
            $searched = true;
            $order = Order::where('order_number', strtoupper(trim($request->get('order'))))
                ->where('phone', bd_phone($request->get('phone')) ?? '-')
                ->with(['items', 'histories'])->first();
        }
        return view('site.track', compact('order', 'searched'));
    }
}
