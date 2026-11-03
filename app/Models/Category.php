<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'show_on_home' => 'boolean'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function subProducts()
    {
        return $this->hasMany(Product::class, 'subcategory_id');
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeTop(Builder $q): Builder
    {
        return $q->whereNull('parent_id');
    }

    public function getUrlAttribute(): string
    {
        return route('collection', $this->slug);
    }
}
