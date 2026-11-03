<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_approved' => 'boolean'];

    protected static function booted(): void
    {
        // Keep the product's cached rating in step with approved reviews.
        $sync = fn (Review $r) => $r->product?->refreshRating();
        static::saved($sync);
        static::deleted($sync);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
