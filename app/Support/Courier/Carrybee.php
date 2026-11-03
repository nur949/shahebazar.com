<?php

namespace App\Support\Courier;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Carrybee courier merchant API.
 * Keys: Settings > Courier (carrybee_api_key, carrybee_secret_key, carrybee_base_url).
 */
class Carrybee
{
    protected static function base(): string
    {
        return rtrim(setting('carrybee_base_url') ?: 'https://api.carrybee.co', '/');
    }

    public static function configured(): bool
    {
        return (bool) setting('carrybee_api_key');
    }

    /** Book a parcel. Returns ['consignment_id', 'tracking_code', 'status']. */
    public static function createOrder(Order $order, ?string $note = null): array
    {
        if (! self::configured()) {
            throw new RuntimeException('Add your Carrybee API key in Settings > Courier first.');
        }
        $request = Http::timeout(25)->acceptJson()->withToken(setting('carrybee_api_key'));
        if ($secret = setting('carrybee_secret_key')) {
            $request = $request->withHeaders(['Secret-Key' => $secret]);
        }
        $cod = $order->payment_status === 'paid' ? 0 : (float) $order->total;
        $res = $request->post(self::base().'/api/v1/orders', [
            'merchant_order_id' => $order->order_number,
            'invoice' => $order->order_number,
            'recipient_name' => mb_substr($order->customer_name, 0, 100),
            'recipient_phone' => $order->phone,
            'recipient_address' => mb_substr(trim($order->address.($order->city ? ', '.$order->city : '')), 0, 250),
            'recipient_city' => $order->city ?: (setting('carrybee_city') ?: 'Dhaka'),
            'amount_to_collect' => round($cod),
            'cod_amount' => round($cod),
            'item_quantity' => max(1, (int) $order->items->sum('qty')),
            'item_weight' => (float) (setting('carrybee_item_weight') ?: 0.5),
            'item_description' => mb_substr($order->items->pluck('name')->implode(', '), 0, 250),
            'note' => $note ?: $order->note,
        ]);
        $json = $res->json() ?? [];

        // Response key naming varies between API versions; accept the common shapes.
        $consignment = $json['data']['consignment_id'] ?? $json['consignment']['consignment_id'] ?? $json['consignment_id'] ?? $json['data']['tracking_id'] ?? null;
        if (! $res->successful() || ! $consignment) {
            $msg = $json['message'] ?? ('Request failed (HTTP '.$res->status().').');
            if (! empty($json['errors'])) {
                $msg .= ' '.collect($json['errors'])->flatten()->implode(' ');
            }
            throw new RuntimeException('Carrybee: '.$msg);
        }

        return [
            'consignment_id' => (string) $consignment,
            'tracking_code' => (string) ($json['data']['tracking_code'] ?? $json['consignment']['tracking_code'] ?? $json['data']['tracking_id'] ?? $consignment),
            'status' => (string) ($json['data']['status'] ?? 'pending'),
        ];
    }
}
