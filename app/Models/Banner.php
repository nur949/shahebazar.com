<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    public const POSITIONS = [
        'hero' => 'Beside the home slider',
        'middle' => 'Home page, between product rows',
        'shop' => 'Top of the shop page',
    ];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeAt(Builder $q, string $position): Builder
    {
        return $q->active()->where('position', $position);
    }
}
