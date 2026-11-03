<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductCustomerController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::orderBy('name')->get(['id', 'name']);
        $productId = $request->query('product_id');
        $status = $request->query('status');

        $customers = $productId
            ? $this->query((int) $productId, $status)->paginate(25)->withQueryString()
            : null;

        $product = $productId ? Product::find($productId) : null;

        return view('admin.product-customers', compact('products', 'customers', 'product', 'productId', 'status'));
    }

    public function export(Request $request)
    {
        $request->validate(['product_id' => 'required|integer|exists:products,id']);
        $product = Product::findOrFail($request->query('product_id'));
        $rows = $this->query($product->id, $request->query('status'))->get();

        $filename = 'customers-'.$product->slug.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel renders Bengali correctly
            fputcsv($out, ['SL', 'Customer Name', 'Phone', 'WhatsApp Link', 'Address', 'Total Qty', 'Orders', 'Total Spent', 'Last Order', 'Last Status']);
            foreach ($rows as $i => $r) {
                fputcsv($out, [
                    $i + 1,
                    $r->name,
                    $r->phone,
                    'https://wa.me/'.self::waNumber($r->phone),
                    $r->address,
                    $r->qty,
                    $r->orders_count,
                    $r->spent,
                    $r->last_order,
                    $r->last_status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function waNumber(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return str_starts_with($digits, '0') ? '88'.$digits : $digits;
    }

    private function query(int $productId, ?string $status)
    {
        // One row per phone: aggregated purchases of this product.
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $productId)
            ->when($status, fn ($q) => $q->where('orders.status', $status))
            ->groupBy('orders.phone')
            ->orderByDesc(DB::raw('MAX(orders.created_at)'))
            ->select([
                'orders.phone',
                DB::raw('SUBSTRING_INDEX(GROUP_CONCAT(orders.customer_name ORDER BY orders.created_at DESC), ",", 1) as name'),
                DB::raw('SUBSTRING_INDEX(GROUP_CONCAT(orders.address ORDER BY orders.created_at DESC SEPARATOR "||"), "||", 1) as address'),
                DB::raw('SUM(order_items.qty) as qty'),
                DB::raw('COUNT(DISTINCT orders.id) as orders_count'),
                DB::raw('SUM(order_items.total) as spent'),
                DB::raw('MAX(orders.created_at) as last_order'),
                DB::raw('SUBSTRING_INDEX(GROUP_CONCAT(orders.status ORDER BY orders.created_at DESC), ",", 1) as last_status'),
            ]);
    }
}
