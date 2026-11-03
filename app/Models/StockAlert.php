<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAlert extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_notified' => 'boolean'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
