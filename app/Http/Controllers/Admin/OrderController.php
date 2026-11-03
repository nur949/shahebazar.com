<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedEntry;
use App\Models\Order;
use App\Models\User;
use App\Support\Courier\Carrybee;
use App\Support\Courier\Pathao;
use App\Support\Courier\Steadfast;
use App\Support\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $status = isset(Order::STATUSES[$status]) ? $status : null;
        $q = trim((string) $request->query('q', ''));
        $perPage = min(100, max(10, (int) $request->query('per_page', 20)));
        $scopedAgent = auth()->user()->isScopedCallAgent();

        // Pending tab: staff who can assign see the unassigned queue by default.
        // ?agent=<id> drills into one agent's pending orders, ?agent=all shows every pending order.
        $agentFilter = $request->query('agent');

        // Cancelled tab: ?blocked=only lists orders whose IP or device is on the block list.
        $blockedFilter = $request->query('blocked');
        $blockedIps = $blockedDevices = [];
        $cancelledBlockedCount = $cancelledCleanCount = 0;
        if ($status === 'cancelled' && ! $scopedAgent) {
            $blockedIps = BlockedEntry::where('type', 'ip')->pluck('value')->all();
            $blockedDevices = BlockedEntry::where('type', 'device')->pluck('value')->all();
            $cancelledBlockedCount = ($blockedIps || $blockedDevices)
                ? Order::where('status', 'cancelled')->where(fn ($w) => $w->whereIn('ip', $blockedIps)->orWhereIn('device_id', $blockedDevices))->count()
                : 0;
            $cancelledCleanCount = Order::where('status', 'cancelled')->count() - $cancelledBlockedCount;
        }

        $query = Order::with('items.product', 'agent', 'comments')->withCount(['comments', 'items'])
            ->when($scopedAgent, fn ($w) => $w->where('assigned_to', auth()->id()))
            ->when(! $scopedAgent && $status === 'pending', function ($w) use ($agentFilter) {
                if ($agentFilter === 'all') {
                    return;
                }
                ctype_digit((string) $agentFilter) ? $w->where('assigned_to', (int) $agentFilter) : $w->whereNull('assigned_to');
            })
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($status === 'cancelled' && ! $scopedAgent, function ($w) use ($blockedFilter, $blockedIps, $blockedDevices) {
                if ($blockedFilter === 'only') {
                    $w->where(fn ($x) => $x->whereIn('ip', $blockedIps)->orWhereIn('device_id', $blockedDevices));
                } elseif ($blockedIps || $blockedDevices) {
                    $w->where(fn ($x) => $x->whereNotIn('ip', $blockedIps)->orWhereNull('ip'))
                        ->where(fn ($x) => $x->whereNotIn('device_id', $blockedDevices)->orWhereNull('device_id'));
                }
            })
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('order_number', 'like', "%{$q}%")
                ->orWhere('phone', 'like', '%'.(bd_phone($q) ?? $q).'%')
                ->orWhere('customer_name', 'like', "%{$q}%")
                ->orWhere('transaction_id', 'like', "%{$q}%")))
            ->when($request->query('courier'), fn ($w, $c) => $c === 'none' ? $w->whereNull('courier') : $w->where('courier', $c))
            ->when($request->filled('from'), fn ($w) => $w->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($w) => $w->whereDate('created_at', '<=', $request->query('to')))
            ->latest();

        if ($request->boolean('export') && auth()->user()->canSection('reports')) {
            return $this->export($query->get());
        }

        $orders = $query->paginate($perPage)->withQueryString();

        $pendingByAgent = collect();
        $pendingUnassignedCount = 0;
        if (! $scopedAgent) {
            $pendingUnassignedCount = Order::where('status', 'pending')->whereNull('assigned_to')->count();
            $pendingByAgent = Order::where('status', 'pending')->whereNotNull('assigned_to')
                ->selectRaw('assigned_to, COUNT(*) as c')->groupBy('assigned_to')->with('agent:id,name')->get()
                ->map(fn ($row) => ['id' => $row->assigned_to, 'name' => $row->agent->name ?? 'Unknown', 'count' => $row->c])
                ->sortByDesc('count')->values();
        }

        return view('admin.orders.index', compact(
            'orders', 'status', 'q', 'perPage', 'agentFilter', 'pendingByAgent', 'pendingUnassignedCount',
            'blockedFilter', 'cancelledBlockedCount', 'cancelledCleanCount'
        ));
    }

    public function show(Order $order)
    {
        $this->authorizeOrder($order);
        $order->load(['items.product', 'histories.user', 'agent', 'comments']);
        $previous = Order::where('phone', $order->phone)->where('id', '!=', $order->id)->latest()->take(5)->get();
        return view('admin.orders.show', compact('order', 'previous'));
    }

    public function invoice(Order $order)
    {
        abort_unless(auth()->user()->hasPerm('orders-invoice-print'), 403, 'You do not have permission to print invoices.');
        $this->authorizeOrder($order);
        $order->load('items.product');
        return view('admin.orders.invoice', compact('order'));
    }

    public function update(Request $request, Order $order)
    {
        $this->authorizeOrder($order);
        $canStatus = $request->user()->hasPerm('orders-status-change');
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', Order::statuses()),
            'payment_status' => 'required|in:unpaid,paid,refunded',
            'note' => 'nullable|string|max:1000',
            'admin_note' => 'nullable|string|max:3000',
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:500',
        ]);

        $order->fill([
            'customer_name' => clean_dashes($data['customer_name']),
            'phone' => bd_phone($data['phone']) ?? $data['phone'],
            'address' => clean_dashes($data['address']),
            'admin_note' => ! empty($data['admin_note']) ? clean_dashes($data['admin_note']) : null,
        ] + ($canStatus ? ['payment_status' => $data['payment_status']] : []))->save();

        if ($canStatus) {
            $order->changeStatus($data['status'], ! empty($data['note']) ? clean_dashes($data['note']) : null, $request->user()->id);
        }

        return back()->with('success', 'Order '.$order->order_number.' updated.');
    }

    /** Status change from the list (keeps stock in step, one order at a time). */
    public function bulkStatus(Request $request)
    {
        abort_unless($request->user()->hasPerm('orders-status-change'), 403, 'You do not have permission to change order status.');
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', Order::statuses()),
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);
        $orders = $this->scoped(Order::whereIn('id', $data['ids']))->with('items.product')->get();
        foreach ($orders as $order) {
            $order->changeStatus($data['status'], 'Status changed from the order list.', $request->user()->id);
        }
        return back()->with('success', $orders->count().' order(s) set to '.Order::STATUSES[$data['status']].'.');
    }

    public function bulkAssign(Request $request)
    {
        abort_unless($request->user()->hasPerm('callcenter-assign'), 403);
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'agent_id' => 'nullable|string', // user id, 'random', or empty to unassign
        ]);
        $pick = $data['agent_id'] ?? '';

        if ($pick === '') {
            $count = Order::whereIn('id', $data['ids'])->update(['assigned_to' => null, 'assigned_at' => null]);
            return back()->with('success', $count.' order(s) unassigned.');
        }
        if ($pick === 'random') {
            $pool = User::whereNotNull('role_id')->where('is_admin', false)->pluck('id')->shuffle()->values();
            if ($pool->isEmpty()) {
                return back()->with('error', 'No agents available. Give a staff user a role first.');
            }
            foreach (array_values($data['ids']) as $i => $id) {
                Order::whereKey($id)->update(['assigned_to' => $pool[$i % $pool->count()], 'assigned_at' => now()]);
            }
            return back()->with('success', count($data['ids']).' order(s) randomly assigned among '.$pool->count().' agent(s).');
        }

        $request->validate(['agent_id' => 'exists:users,id']);
        $count = Order::whereIn('id', $data['ids'])->update(['assigned_to' => (int) $pick, 'assigned_at' => now()]);
        return back()->with('success', $count.' order(s) assigned.');
    }

    /** Book the parcel with a courier (or record an own-delivery tracking code). */
    public function sendCourier(Request $request, Order $order)
    {
        abort_unless($request->user()->hasPerm('orders-courier-send'), 403, 'You do not have permission to book couriers.');
        $this->authorizeOrder($order);
        $data = $request->validate([
            'courier' => 'required|in:'.implode(',', array_keys(Order::COURIERS)),
            'city' => 'nullable|required_if:courier,pathao|integer',
            'zone' => 'nullable|required_if:courier,pathao|integer',
            'area' => 'nullable|integer',
            'weight' => 'nullable|numeric|min:0.1|max:10',
            'courier_note' => 'nullable|string|max:250',
            'manual_name' => 'nullable|string|max:60',
            'tracking_code' => 'nullable|string|max:60',
        ], ['city.required_if' => 'Choose the Pathao city.', 'zone.required_if' => 'Choose the Pathao zone.']);

        if ($order->consignment_id && $data['courier'] !== 'manual') {
            return back()->with('error', 'This order is already booked with '.$order->courier_label.' (consignment '.$order->consignment_id.').');
        }

        try {
            $result = match ($data['courier']) {
                'steadfast' => Steadfast::createOrder($order, $data['courier_note'] ?? null),
                'pathao' => Pathao::createOrder($order, (int) $data['city'], (int) $data['zone'], $data['area'] ?? null, (float) ($data['weight'] ?? 0.5), $data['courier_note'] ?? null),
                'carrybee' => Carrybee::createOrder($order, $data['courier_note'] ?? null),
                default => ['consignment_id' => null, 'tracking_code' => $data['tracking_code'] ?? null, 'status' => $data['manual_name'] ?? 'Own delivery'],
            };
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', $e->getMessage());
        }

        $manual = $data['courier'] === 'manual' ? ($data['manual_name'] ?: 'our delivery team') : null;
        $this->markBooked($order, $data['courier'], $result, $request->user()->id, $manual);

        return back()->with('success', 'Order '.$order->order_number.' booked with '.($manual ?: $order->courier_label).'.');
    }

    /** Ask the courier for the latest parcel status. */
    public function refreshCourier(Request $request, Order $order)
    {
        abort_unless(in_array($order->courier, ['steadfast', 'pathao'], true) && $order->consignment_id, 404);
        try {
            $status = $order->courier === 'steadfast' ? Steadfast::status($order) : Pathao::status($order);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        $order->forceFill(['courier_status' => $status])->save();
        if (in_array(strtolower($status), ['delivered', 'delivered_approval_pending'], true) && $order->status !== 'delivered') {
            $order->changeStatus('delivered', 'Delivered by '.$order->courier_label.'.', $request->user()->id);
        }
        return back()->with('success', $order->courier_label.' status: '.str_replace('_', ' ', $status).'.');
    }

    /** Send the selected orders to one courier from the order list. */
    public function bulkCourier(Request $request)
    {
        abort_unless($request->user()->hasPerm('orders-courier-send'), 403, 'You do not have permission to book couriers.');
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'integer',
            'courier' => 'required|in:steadfast,pathao,carrybee',
        ]);
        $label = Order::COURIERS[$data['courier']];

        if ($data['courier'] === 'pathao' && (! setting('pathao_default_city') || ! setting('pathao_default_zone'))) {
            return back()->with('error', 'Bulk Pathao booking needs a default city and zone ID in Settings > Courier. You can also book one order at a time from the order page.');
        }

        $done = 0;
        $failed = [];
        foreach ($this->scoped(Order::whereIn('id', $data['ids']))->whereNull('consignment_id')->with('items.product')->get() as $order) {
            try {
                $result = match ($data['courier']) {
                    'steadfast' => Steadfast::createOrder($order),
                    'carrybee' => Carrybee::createOrder($order),
                    'pathao' => Pathao::createOrder($order, (int) setting('pathao_default_city'), (int) setting('pathao_default_zone'), null, (float) (setting('pathao_item_weight') ?: 0.5)),
                };
                $this->markBooked($order, $data['courier'], $result, $request->user()->id);
                $done++;
            } catch (\Throwable $e) {
                $failed[] = $order->order_number.': '.$e->getMessage();
                if (str_contains($e->getMessage(), 'Settings > Courier')) {
                    break;
                }
            }
        }
        $msg = $done.' '.Str::plural('order', $done).' sent to '.$label.'.';
        return back()->with($failed ? 'error' : 'success', $failed ? $msg.' Problems: '.implode(' | ', array_slice($failed, 0, 5)) : $msg);
    }

    /** Pathao city, zone and area lists for the booking form. */
    public function pathaoLocations(Request $request)
    {
        try {
            if ($zone = (int) $request->get('zone')) {
                return response()->json(Pathao::areas($zone));
            }
            if ($city = (int) $request->get('city')) {
                return response()->json(Pathao::zones($city));
            }
            return response()->json(Pathao::cities());
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy(Order $order)
    {
        abort_unless(auth()->user()->hasPerm('orders-delete'), 403, 'You do not have permission to delete orders.');
        // Put stock back before removing an order that still holds it.
        if (! in_array($order->status, Order::RELEASED, true)) {
            $order->changeStatus('cancelled', 'Order deleted.', auth()->id());
        }
        $number = $order->order_number;
        $order->delete();
        return redirect()->route('admin.orders.index')->with('success', 'Order '.$number.' deleted.');
    }

    protected function markBooked(Order $order, string $courier, array $result, ?int $userId, ?string $manualName = null): void
    {
        $order->forceFill([
            'courier' => $courier,
            'consignment_id' => ($result['consignment_id'] ?? null) ?: null,
            'tracking_code' => ($result['tracking_code'] ?? null) ?: $order->tracking_code,
            'courier_status' => $result['status'] ?? null,
            'courier_fee' => $result['fee'] ?? null,
            'courier_sent_at' => now(),
        ])->save();

        $label = $manualName ?: $order->courier_label;
        $note = 'Handed to '.$label.($order->tracking_code ? ', tracking '.$order->tracking_code : ($order->consignment_id ? ', consignment '.$order->consignment_id : '')).'.';
        $order->changeStatus(in_array($order->status, ['pending', 'hold', 'confirmed', 'processing'], true) ? 'shipped' : $order->status, $note, $userId);
    }

    /** Call agents without assign rights only reach the orders assigned to them. */
    protected function authorizeOrder(Order $order): void
    {
        $user = auth()->user();
        abort_if($user->isScopedCallAgent() && $order->assigned_to !== $user->id, 403, 'This order is not assigned to you.');
    }

    protected function scoped($query)
    {
        $user = auth()->user();
        return $user->isScopedCallAgent() ? $query->where('assigned_to', $user->id) : $query;
    }

    protected function export($orders)
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Order', 'Date', 'Customer', 'Phone', 'Address', 'Area', 'Items', 'Subtotal', 'Shipping', 'Discount', 'Total', 'Payment', 'Payment status', 'Status', 'Courier', 'Tracking', 'Agent']);
        foreach ($orders as $o) {
            fputcsv($out, array_map(fn ($v) => Sanitizer::csvCell((string) $v), [
                $o->order_number, dhaka_time($o->created_at), $o->customer_name, $o->phone, $o->address, $o->area,
                $o->items_count, $o->subtotal, $o->shipping, $o->discount, $o->total, $o->payment_label, $o->payment_status, $o->status_label,
                $o->courier_label, $o->tracking_code ?: $o->consignment_id, $o->agent?->name,
            ]));
        }
        rewind($out);
        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="orders-'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
