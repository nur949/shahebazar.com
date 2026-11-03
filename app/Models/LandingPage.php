<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandingPage extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getPriceAttribute(): float
    {
        return (float) ($this->offer_price ?? $this->product?->final_price ?? 0);
    }

    public function getFeatureListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) $this->features))));
    }

    public function isDonation(): bool
    {
        return $this->type === 'donation';
    }

    public function getPresetListAttribute(): array
    {
        $presets = array_values(array_filter(array_map(
            fn ($v) => (int) trim($v),
            explode(',', (string) ($this->preset_amounts ?: '100,500,1000,2000,5000'))
        )));

        return $presets ?: [100, 500, 1000, 2000, 5000];
    }

    public function getRaisedPercentAttribute(): int
    {
        if (! $this->goal_amount || $this->goal_amount <= 0) {
            return 0;
        }

        return (int) min(100, round($this->raised_amount / $this->goal_amount * 100));
    }
}
