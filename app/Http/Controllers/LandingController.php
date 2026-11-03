<?php

namespace App\Http\Controllers;

use App\Http\Middleware\DeviceIdMiddleware;
use App\Models\LandingPage;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Single product (or donation) landing pages built in Admin > Landing Page. */
class LandingController extends Controller
{
    public function show(string $slug)
    {
        $page = LandingPage::where('slug', $slug)->where('is_active', true)->with('product')->firstOrFail();
        abort_if(! $page->isDonation() && ! $page->product, 404);
        $page->increment('views');

        return view('site.landing', [
            'page' => $page,
            'shipInside' => Cart::shippingFee('inside', 0),
            'shipOutside' => Cart::shippingFee('outside', 0),
        ]);
    }

    public function order(Request $request, string $slug)
    {
        $page = LandingPage::where('slug', $slug)->where('is_active', true)->where('type', 'product')->with('product')->firstOrFail();
        abort_unless($page->product && $page->product->is_active, 404);

        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:500',
            'area' => 'required|in:inside,outside',
            'qty' => 'required|integer|min:1|max:20',
        ]);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Please enter a valid Bangladeshi mobile number, for example 01712345678.']);
        }
        if (CheckoutController::isDuplicate($phone)) {
            throw ValidationException::withMessages(['phone' => CheckoutController::duplicateMessage()]);
        }

        $order = DB::transaction(function () use ($data, $page, $phone, $request) {
            $product = Product::whereKey($page->product_id)->lockForUpdate()->first();
            $qty = (int) $data['qty'];
            if ($product->stock < $qty) {
                throw ValidationException::withMessages(['qty' => 'Only '.max(0, $product->stock).' left in stock.']);
            }
            $price = $page->price;
            $subtotal = $price * $qty;
            $shipping = Cart::shippingFee($data['area'], $subtotal);

            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'customer_id' => $request->user('customer')?->id,
                'customer_name' => clean_dashes($data['customer_name']),
                'phone' => $phone,
                'address' => clean_dashes($data['address']),
                'area' => $data['area'],
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'total' => $subtotal + $shipping,
                'payment_method' => 'cod',
                'status' => 'pending',
                'note' => 'Landing page: '.$page->title,
                'ip' => $request->ip(),
                'device_id' => DeviceIdMiddleware::id($request),
            ]);
            $order->items()->create([
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'image' => $product->image,
                'price' => $price,
                'qty' => $qty,
                'total' => $subtotal,
            ]);
            $product->decrement('stock', $qty, ['sold' => DB::raw('sold + '.$qty)]);
            $order->histories()->create(['status' => 'pending', 'note' => 'Order placed from landing page '.$page->title.'.']);

            return $order;
        });

        return $this->finish($order);
    }

    public function donate(Request $request, string $slug)
    {
        $page = LandingPage::where('slug', $slug)->where('is_active', true)->where('type', 'donation')->firstOrFail();
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'amount' => 'required|numeric|min:10|max:10000000',
        ]);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Please enter a valid Bangladeshi mobile number, for example 01712345678.']);
        }
        $amount = round((float) $data['amount'], 2);

        $order = DB::transaction(function () use ($data, $page, $phone, $amount, $request) {
            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'customer_id' => $request->user('customer')?->id,
                'customer_name' => clean_dashes($data['customer_name']),
                'phone' => $phone,
                'address' => clean_dashes($data['address'] ?? '') ?: 'N/A',
                'area' => 'inside',
                'subtotal' => $amount,
                'total' => $amount,
                'payment_method' => 'cod',
                'status' => 'pending',
                'note' => 'Donation: '.$page->title,
                'ip' => $request->ip(),
                'device_id' => DeviceIdMiddleware::id($request),
            ]);
            $order->items()->create(['product_id' => $page->product_id, 'name' => 'Donation: '.$page->title, 'price' => $amount, 'qty' => 1, 'total' => $amount]);
            $order->histories()->create(['status' => 'pending', 'note' => 'Donation pledged on '.$page->title.'.']);
            $page->increment('raised_amount', $amount);
            $page->increment('donor_count');
            return $order;
        });

        return $this->finish($order);
    }

    protected function finish(Order $order)
    {
        session(['last_order' => $order->order_number]);
        Notifier::send('New order '.$order->order_number.' ('.money($order->total).')', [
            'Order' => $order->order_number,
            'Customer' => $order->customer_name,
            'Phone' => $order->phone,
            'Address' => $order->address,
            'Items' => $order->items->map(fn ($i) => $i->qty.' x '.$i->name)->implode(', '),
            'Total' => money($order->total),
            'Note' => $order->note,
            'Admin link' => route('admin.orders.show', $order),
        ]);
        return redirect()->route('order.complete', $order->order_number);
    }
}
