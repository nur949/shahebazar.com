<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CourierController extends Controller
{
    // BD Courier fraud check: courier-wise delivery history for a phone number.
    public function fraudCheck(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $key = setting('bdcourier_api_key');
        if (! $key) {
            return response()->json(['ok' => false, 'message' => 'BD Courier API key not set. Add it in Settings > Fraud check API.']);
        }

        $phone = preg_replace('/\D/', '', (string) $request->query('phone'));

        try {
            $response = Http::timeout(25)
                ->withToken($key)
                ->post('https://bdcourier.com/api/courier-check', ['phone' => $phone]);

            $json = $response->json();

            if (! $response->successful() || ! is_array($json)) {
                return response()->json(['ok' => false, 'message' => 'API error: HTTP '.$response->status()]);
            }

            // Normalize: courierData holds per-courier stats + summary.
            $data = $json['courierData'] ?? $json['data'] ?? $json;
            $rows = [];
            $summary = null;

            foreach ((array) $data as $courier => $stats) {
                if (! is_array($stats)) {
                    continue;
                }
                $row = [
                    'name' => ucfirst((string) $courier),
                    'total' => $stats['total_parcel'] ?? $stats['total'] ?? 0,
                    'success' => $stats['success_parcel'] ?? $stats['success'] ?? 0,
                    'cancelled' => $stats['cancelled_parcel'] ?? $stats['cancel'] ?? 0,
                    'ratio' => $stats['success_ratio'] ?? null,
                ];
                if ($row['ratio'] === null && $row['total'] > 0) {
                    $row['ratio'] = round($row['success'] / $row['total'] * 100, 2);
                }
                if (strtolower((string) $courier) === 'summary') {
                    $summary = $row;
                } else {
                    $rows[] = $row;
                }
            }

            return response()->json(['ok' => true, 'phone' => $phone, 'rows' => $rows, 'summary' => $summary]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Request failed: '.$e->getMessage()]);
        }
    }
}
