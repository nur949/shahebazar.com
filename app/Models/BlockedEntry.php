<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BlockedEntry extends Model
{
    protected $guarded = [];

    public static function isBlocked(?string $ip, ?string $deviceId): bool
    {
        $all = Cache::remember('blocked.entries', 300, fn () => static::all(['type', 'value'])
            ->groupBy('type')
            ->map(fn ($g) => $g->pluck('value')->flip()->all())
            ->all());

        if ($ip && isset($all['ip'][$ip])) {
            return true;
        }

        return $deviceId && isset($all['device'][$deviceId]);
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('blocked.entries'));
        static::deleted(fn () => Cache::forget('blocked.entries'));
    }
}
