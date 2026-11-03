<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;

class DashboardController extends Controller
{
    public function __invoke()
    {
        // Cancelled and returned orders do not count as sales.
        $sales = fn () => Order::whereNotIn('status', Order::RELEASED);

        $stats = [
            'total_orders' => Order::count(),
            'today_orders' => Order::whereDate('created_at', today())->count(),
            'products' => Product::count(),
            'customers' => Customer::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'today_sales' => (float) $sales()->whereDate('created_at', today())->sum('total'),
            'month_sales' => (float) $sales()->where('created_at', '>=', now()->startOfMonth())->sum('total'),
            'total_sales' => (float) $sales()->sum('total'),
        ];

        // Last 14 days, every day present even when it had no orders.
        $from = today()->subDays(13);
        $rows = $sales()->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) d, COUNT(*) orders, SUM(total) sales')->groupBy('d')->get()->keyBy('d');
        $chart = collect(range(0, 13))->map(function ($i) use ($from, $rows) {
            $day = $from->copy()->addDays($i);
            $r = $rows->get($day->toDateString());
            return ['d' => $day->format('d M'), 'orders' => (int) ($r->orders ?? 0), 'sales' => (float) ($r->sales ?? 0)];
        });

        $low = (int) setting('low_stock_threshold', 5);

        return view('admin.dashboard', [
            'stats' => $stats,
            'chart' => $chart,
            'latestOrders' => Order::latest()->take(7)->get(),
            'latestCustomers' => Customer::latest()->take(10)->get(),
            'lowStock' => Product::where('stock', '<=', $low)->orderBy('stock')->take(6)->get(),
        ]);
    }
}
