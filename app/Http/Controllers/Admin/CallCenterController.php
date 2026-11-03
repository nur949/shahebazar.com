<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class CallCenterController extends Controller
{
    // Statuses counted as "approved" work for efficiency.
    private const APPROVED = ['confirmed', 'processing', 'shipped', 'delivered'];

    public function index(Request $request)
    {
        $from = $request->query('from', now()->subDays(29)->toDateString());
        $to = $request->query('to', now()->toDateString());
        $range = [$from.' 00:00:00', $to.' 23:59:59'];

        $viewer = auth()->user();
        $canAssign = $viewer->is_admin || $viewer->hasPerm('callcenter-assign');

        // Agents without assign rights are on this page to see their own
        // numbers, not the whole team's, so scope everything to just them.
        $agents = $canAssign ? $this->agents() : collect([$viewer]);

        $stats = [
            'pending' => Order::whereNull('assigned_to')->where('status', 'pending')->count(),
            'assigned_pending' => $canAssign
                ? Order::whereNotNull('assigned_to')->where('status', 'pending')->count()
                : Order::where('assigned_to', $viewer->id)->where('status', 'pending')->count(),
            'hold' => Order::whereNull('assigned_to')->where('status', 'hold')->count(),
            'assigned_hold' => $canAssign
                ? Order::whereNotNull('assigned_to')->where('status', 'hold')->count()
                : Order::where('assigned_to', $viewer->id)->where('status', 'hold')->count(),
            'active_agents' => $agents->count(),
        ];

        $summary = $agents->map(function (User $agent) use ($range) {
            $counts = Order::where('assigned_to', $agent->id)
                ->whereBetween('assigned_at', $range)
                ->selectRaw('status, COUNT(*) as c')
                ->groupBy('status')
                ->pluck('c', 'status');

            $total = $counts->sum();
            $approved = $counts->only(self::APPROVED)->sum();

            return [
                'id' => $agent->id,
                'name' => $agent->name,
                'approved' => $approved,
                'pending' => $counts['pending'] ?? 0,
                'hold' => $counts['hold'] ?? 0,
                'processing' => $counts['processing'] ?? 0,
                'cancelled' => $counts['cancelled'] ?? 0,
                'returned' => $counts['returned'] ?? 0,
                'total' => $total,
                'efficiency' => $total > 0 ? (int) round($approved / $total * 100) : 0,
            ];
        })->values();

        $unassignedOrders = Order::whereNull('assigned_to')
            ->where('status', 'pending')
            ->latest()
            ->take(50)
            ->get(['id', 'order_number', 'customer_name', 'phone', 'total', 'created_at']);

        return view('admin.call-center', compact('stats', 'summary', 'agents', 'from', 'to', 'unassignedOrders', 'canAssign'));
    }

    public function assign(Request $request)
    {
        $this->authorizeAssign();

        $data = $request->validate([
            'agent_ids' => 'required|array|min:1',
            'agent_ids.*' => 'integer|exists:users,id',
            'quantity' => 'required|integer|min:1|max:500',
        ]);

        $agentIds = User::whereIn('id', $data['agent_ids'])
            ->get()
            ->filter(fn ($u) => $u->canAccessAdmin())
            ->pluck('id')
            ->values();

        if ($agentIds->isEmpty()) {
            return back()->with('error', 'Selected users have no admin access.');
        }

        // Random pick of unassigned pending orders, then round-robin over
        // shuffled agents = even random distribution.
        $orders = Order::whereNull('assigned_to')
            ->where('status', 'pending')
            ->inRandomOrder()
            ->take($data['quantity'])
            ->get();

        if ($orders->isEmpty()) {
            return back()->with('error', 'No unassigned pending orders available.');
        }

        $shuffled = $agentIds->shuffle();
        foreach ($orders as $i => $order) {
            $order->update([
                'assigned_to' => $shuffled[$i % $shuffled->count()],
                'assigned_at' => now(),
            ]);
        }

        return back()->with('success', $orders->count().' order(s) randomly distributed among '.$shuffled->count().' agent(s).');
    }

    public function unassign(Request $request)
    {
        $this->authorizeAssign();

        $data = $request->validate([
            'agent_id' => 'nullable|integer|exists:users,id',
            'only_pending' => 'nullable|boolean',
        ]);

        $query = Order::whereNotNull('assigned_to')
            ->when($data['agent_id'] ?? null, fn ($q, $id) => $q->where('assigned_to', $id))
            ->when($request->boolean('only_pending'), fn ($q) => $q->where('status', 'pending'));

        $count = $query->update(['assigned_to' => null, 'assigned_at' => null]);

        return back()->with('success', $count.' order(s) unassigned.');
    }

    public function assignSingle(Request $request, Order $order)
    {
        $this->authorizeAssign();

        $data = $request->validate(['agent_id' => 'nullable|integer|exists:users,id']);

        $order->update([
            'assigned_to' => $data['agent_id'] ?: null,
            'assigned_at' => $data['agent_id'] ? now() : null,
        ]);

        return back()->with('success', $data['agent_id'] ? 'Order assigned.' : 'Order unassigned.');
    }

    private function authorizeAssign(): void
    {
        $user = auth()->user();

        abort_unless($user->is_admin || ($user->role && $user->role->hasPermission('callcenter-assign')), 403);
    }

    private function agents()
    {
        // Call agents = users whose role includes the callcenter module (or any staff role with orders access), excluding super admins.
        return User::with('role.permissions')
            ->whereNotNull('role_id')
            ->where('is_admin', false)
            ->get()
            ->filter(fn (User $u) => $u->role && ($u->role->hasModule('callcenter') || $u->role->hasModule('orders')))
            ->values();
    }
}
