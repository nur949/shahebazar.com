<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->query('from', now()->subDays(29)->toDateString());
        $to = $request->query('to', now()->toDateString());

        $base = Order::whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59']);

        $summary = [
            'orders' => (clone $base)->count(),
            'sales' => (float) (clone $base)->where('status', '!=', 'cancelled')->sum('total'),
            'delivered' => (clone $base)->where('status', 'delivered')->count(),
            'cancelled' => (clone $base)->where('status', 'cancelled')->count(),
        ];

        $daily = (clone $base)->where('status', '!=', 'cancelled')
            ->groupBy('d')->orderByDesc('d')
            ->get([DB::raw('DATE(created_at) as d'), DB::raw('COUNT(*) as orders'), DB::raw('SUM(total) as sales')]);

        $topProducts = OrderItem::whereHas('order', fn ($q) => $q
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->where('status', '!=', 'cancelled'))
            ->groupBy('name')
            ->orderByDesc('sold')
            ->take(10)
            ->get([DB::raw('name as product_name'), DB::raw('SUM(qty) as sold'), DB::raw('SUM(total) as revenue')]);

        return view('admin.reports', compact('summary', 'daily', 'topProducts', 'from', 'to'));
    }
}
