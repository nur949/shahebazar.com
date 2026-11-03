<?php

namespace App\Support\Courier;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Pathao Courier merchant API (Aladdin).
 * Credentials: Settings > Courier (client id/secret, merchant login, store id).
 * The access token is cached until shortly before it expires.
 */
class Pathao
{
    public static function base(): string
    {
        return setting('pathao_sandbox') === '1'
            ? 'https://courier-api-sandbox.pathao.com'
            : 'https://api-hermes.pathao.com';
    }

    public static function configured(): bool
    {
        return setting('pathao_client_id') && setting('pathao_client_secret')
            && setting('pathao_username') && setting('pathao_password') && setting('pathao_store_id');
    }

    protected static function token(): string
    {
        if (! self::configured()) {
            throw new RuntimeException('Add your Pathao client ID, secret, merchant login and store ID in Settings > Courier first.');
        }
        $key = 'pathao_token_'.md5(self::base().setting('pathao_client_id').setting('pathao_username'));
        return Cache::remember($key, 3000, function () {
            $res = Http::acceptJson()->timeout(25)->post(self::base().'/aladdin/api/v1/issue-token', [
                'client_id' => setting('pathao_client_id'),
                'client_secret' => setting('pathao_client_secret'),
                'grant_type' => 'password',
                'username' => setting('pathao_username'),
                'password' => setting('pathao_password'),
            ]);
            $token = $res->json('access_token');
            if (! $res->successful() || ! $token) {
                throw new RuntimeException('Pathao login failed: '.($res->json('message') ?? 'HTTP '.$res->status()));
            }
            return $token;
        });
    }

    protected static function get(string $path): array
    {
        $res = Http::withToken(self::token())->acceptJson()->timeout(25)->get(self::base().$path);
        if (! $res->successful()) {
            throw new RuntimeException('Pathao: '.($res->json('message') ?? 'HTTP '.$res->status()));
        }
        return $res->json('data.data') ?? $res->json('data') ?? [];
    }

    public static function cities(): array
    {
        return Cache::remember('pathao_cities_'.md5(self::base()), 86400, fn () => collect(self::get('/aladdin/api/v1/city-list'))
            ->map(fn ($c) => ['id' => $c['city_id'], 'name' => $c['city_name']])->values()->all());
    }

    public static function zones(int $cityId): array
    {
        return Cache::remember('pathao_zones_'.md5(self::base()).'_'.$cityId, 86400, fn () => collect(self::get('/aladdin/api/v1/cities/'.$cityId.'/zone-list'))
            ->map(fn ($z) => ['id' => $z['zone_id'], 'name' => $z['zone_name']])->values()->all());
    }

    public static function areas(int $zoneId): array
    {
        return Cache::remember('pathao_areas_'.md5(self::base()).'_'.$zoneId, 86400, fn () => collect(self::get('/aladdin/api/v1/zones/'.$zoneId.'/area-list'))
            ->map(fn ($a) => ['id' => $a['area_id'], 'name' => $a['area_name']])->values()->all());
    }

    /** Book a parcel. Returns ['consignment_id', 'status', 'fee']. */
    public static function createOrder(Order $order, int $city, int $zone, ?int $area, float $weight = 0.5, ?string $note = null): array
    {
        $cod = $order->payment_status === 'paid' ? 0 : (float) $order->total;
        $payload = array_filter([
            'store_id' => (int) setting('pathao_store_id'),
            'merchant_order_id' => $order->order_number,
            'recipient_name' => mb_substr($order->customer_name, 0, 100),
            'recipient_phone' => $order->phone,
            'recipient_address' => mb_substr(trim($order->address.($order->city ? ', '.$order->city : '')), 0, 220),
            'recipient_city' => $city,
            'recipient_zone' => $zone,
            'recipient_area' => $area,
            'delivery_type' => 48,
            'item_type' => 2,
            'special_instruction' => $note ?: $order->note,
            'item_quantity' => max(1, (int) $order->items->sum('qty')),
            'item_weight' => max(0.5, min($weight, 10)),
            'amount_to_collect' => (int) round($cod),
            'item_description' => mb_substr($order->items->map(fn ($i) => $i->qty.' x '.$i->name)->implode(', '), 0, 250),
        ], fn ($v) => $v !== null && $v !== '');

        $res = Http::withToken(self::token())->acceptJson()->timeout(25)->post(self::base().'/aladdin/api/v1/orders', $payload);
        $data = $res->json('data') ?? [];
        if (! $res->successful() || empty($data['consignment_id'])) {
            $errors = $res->json('errors');
            $msg = is_array($errors) ? collect($errors)->flatten()->implode(' ') : ($res->json('message') ?? 'HTTP '.$res->status());
            throw new RuntimeException('Pathao: '.$msg);
        }
        return [
            'consignment_id' => (string) $data['consignment_id'],
            'status' => (string) ($data['order_status'] ?? 'Pending'),
            'fee' => isset($data['delivery_fee']) ? (float) $data['delivery_fee'] : null,
        ];
    }

    public static function status(Order $order): string
    {
        $data = self::get('/aladdin/api/v1/orders/'.urlencode($order->consignment_id).'/info');
        return (string) ($data['order_status'] ?? $data['order_status_slug'] ?? 'Unknown');
    }
}
