<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IncompleteOrderController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $filter = $request->query('filter', 'all'); // all | whatsapp | nophone

        $rows = IncompleteOrder::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('address', 'like', "%{$q}%")
                ->orWhere('ip', 'like', "%{$q}%")))
            ->when($filter === 'whatsapp', fn ($query) => $query->whereNotNull('phone')->where('phone', '!=', ''))
            ->when($filter === 'nophone', fn ($query) => $query->where(fn ($w) => $w->whereNull('phone')->orWhere('phone', '')))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'total' => IncompleteOrder::count(),
            'showing' => $rows->count(),
            'whatsapp_ready' => IncompleteOrder::whereNotNull('phone')->where('phone', '!=', '')->count(),
            'latest' => IncompleteOrder::max('updated_at'),
        ];

        return view('admin.incomplete.index', compact('rows', 'stats', 'q', 'filter'));
    }

    public function makeOrder(IncompleteOrder $incomplete)
    {
        $order = $this->convert($incomplete);

        if (! $order) {
            return back()->with('error', 'Cannot convert: phone and cart items are required.');
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order '.$order->order_number.' created from abandoned cart.');
    }

    public function bulkMakeOrder(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'agent_id' => 'nullable|string', // user id, 'random', or empty
        ]);

        $agentPick = $data['agent_id'] ?? '';
        $agentPool = collect();

        if ($agentPick === 'random') {
            $agentPool = User::whereNotNull('role_id')->where('is_admin', false)->pluck('id')->shuffle()->values();
            if ($agentPool->isEmpty()) {
                return back()->with('error', 'No agents available for random assignment.');
            }
        } elseif ($agentPick !== '') {
            $agentPool = collect([(int) $agentPick]);
        }

        $created = 0;
        $skipped = 0;

        foreach (IncompleteOrder::whereIn('id', $data['ids'])->get() as $i => $incomplete) {
            $agentId = $agentPool->isNotEmpty() ? $agentPool[$i % $agentPool->count()] : null;
            if ($this->convert($incomplete, $agentId)) {
                $created++;
            } else {
                $skipped++;
            }
        }

        $msg = $created.' order(s) created'.($agentPool->isNotEmpty() ? ' and assigned' : '');
        if ($skipped) {
            $msg .= '; '.$skipped.' skipped (missing phone or cart)';
        }

        return back()->with($created ? 'success' : 'error', $msg.'.');
    }

    private function convert(IncompleteOrder $incomplete, $agentId = null): ?Order
    {
        // Only phone and cart are required. Missing name or address get placeholders
        // so the sale is not lost while an agent calls to confirm.
        $phone = bd_phone($incomplete->phone);
        if (! $phone || empty($incomplete->cart)) {
            return null;
        }

        $name = $incomplete->name ?: 'Customer';
        $address = $incomplete->address ?: 'N/A';

        $order = DB::transaction(function () use ($incomplete, $agentId, $name, $address, $phone) {
            $lines = collect($incomplete->cart);
            $subtotal = $lines->sum(fn ($i) => ($i['price'] ?? 0) * ($i['qty'] ?? 1));
            $charge = \App\Support\Cart::shippingFee('inside', $subtotal);

            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'customer_id' => Customer::where('phone', $phone)->value('id'),
                'customer_name' => $name,
                'phone' => $phone,
                'address' => $address,
                'area' => 'inside',
                'shipping' => $charge,
                'subtotal' => $subtotal,
                'total' => $subtotal + $charge,
                'payment_method' => 'cod',
                'status' => 'pending',
                'note' => trim('Recovered from incomplete order #'.$incomplete->id
                    .(! $incomplete->name ? '. NAME MISSING, confirm on call' : '')
                    .(! $incomplete->address ? '. ADDRESS MISSING, confirm on call' : '')),
                'ip' => $incomplete->ip,
                'device_id' => $incomplete->device_id,
                'assigned_to' => $agentId,
                'assigned_at' => $agentId ? now() : null,
            ]);

            foreach ($lines as $item) {
                $qty = max(1, (int) ($item['qty'] ?? 1));
                $order->items()->create([
                    'product_id' => Product::whereKey($item['id'] ?? 0)->value('id'),
                    'name' => $item['name'] ?? 'Unknown',
                    'image' => $item['image'] ?? null,
                    'color' => $item['color'] ?? null,
                    'variant' => $item['variant'] ?? null,
                    'price' => $item['price'] ?? 0,
                    'qty' => $qty,
                    'total' => ($item['price'] ?? 0) * $qty,
                ]);
                if (! empty($item['id'])) {
                    Product::whereKey($item['id'])->decrement('stock', $qty, ['sold' => DB::raw('sold + '.$qty)]);
                }
            }
            $order->histories()->create(['status' => 'pending', 'note' => 'Created from an abandoned checkout.', 'user_id' => auth()->id()]);

            return $order;
        });

        $incomplete->delete();

        return $order;
    }

    public function bulkDestroy(Request $request)
    {
        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('error', 'Select at least one cart.');
        }

        $count = IncompleteOrder::whereIn('id', $ids)->delete();

        return back()->with('success', $count.' cart(s) cleaned.');
    }

    public function destroy(IncompleteOrder $incomplete)
    {
        $incomplete->delete();

        return back()->with('success', 'Incomplete order removed.');
    }
}
