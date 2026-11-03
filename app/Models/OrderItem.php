<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    /** Orders from before the mrp column, and wholesale or landing lines, only know the price paid. */
    public function getListPriceAttribute(): float
    {
        return max((float) $this->mrp, (float) $this->price);
    }

    public function getDiscountPercentAttribute(): float
    {
        return $this->list_price > 0 ? round(($this->list_price - $this->price) / $this->list_price * 100, 2) : 0;
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
