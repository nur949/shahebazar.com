<?php

namespace App\Support\Courier;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Steadfast Courier (packzy) merchant API.
 * Keys: Settings > Courier (steadfast_api_key, steadfast_secret_key).
 */
class Steadfast
{
    protected const BASE = 'https://portal.packzy.com/api/v1';

    public static function configured(): bool
    {
        return setting('steadfast_api_key') && setting('steadfast_secret_key');
    }

    protected static function client()
    {
        if (! self::configured()) {
            throw new RuntimeException('Add your Steadfast API key and secret key in Settings > Courier first.');
        }
        return Http::withHeaders([
            'Api-Key' => setting('steadfast_api_key'),
            'Secret-Key' => setting('steadfast_secret_key'),
        ])->acceptJson()->timeout(25);
    }

    /** Book a parcel. Returns ['consignment_id', 'tracking_code', 'status']. */
    public static function createOrder(Order $order, ?string $note = null): array
    {
        $cod = $order->payment_status === 'paid' ? 0 : (float) $order->total;
        $res = self::client()->post(self::BASE.'/create_order', [
            'invoice' => $order->order_number,
            'recipient_name' => mb_substr($order->customer_name, 0, 100),
            'recipient_phone' => $order->phone,
            'recipient_address' => mb_substr(trim($order->address.($order->city ? ', '.$order->city : '')), 0, 250),
            'cod_amount' => round($cod),
            'note' => $note ?: $order->note,
        ]);
        $data = $res->json() ?? [];
        if (! $res->successful() || (int) ($data['status'] ?? 0) !== 200 || empty($data['consignment'])) {
            throw new RuntimeException('Steadfast: '.self::message($data, $res->status()));
        }
        $c = $data['consignment'];
        return [
            'consignment_id' => (string) ($c['consignment_id'] ?? ''),
            'tracking_code' => (string) ($c['tracking_code'] ?? ''),
            'status' => (string) ($c['status'] ?? 'in_review'),
        ];
    }

    public static function status(Order $order): string
    {
        $res = self::client()->get(self::BASE.'/status_by_cid/'.urlencode($order->consignment_id));
        $data = $res->json() ?? [];
        if (! $res->successful() || empty($data['delivery_status'])) {
            throw new RuntimeException('Steadfast: '.self::message($data, $res->status()));
        }
        return (string) $data['delivery_status'];
    }

    public static function balance(): float
    {
        $res = self::client()->get(self::BASE.'/get_balance');
        return (float) ($res->json('current_balance') ?? 0);
    }

    protected static function message(array $data, int $code): string
    {
        if (! empty($data['errors']) && is_array($data['errors'])) {
            return collect($data['errors'])->flatten()->implode(' ');
        }
        return $data['message'] ?? ('Request failed (HTTP '.$code.').');
    }
}
