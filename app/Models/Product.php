<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'colors' => 'array',
        'variants' => 'array',
        'features' => 'array',
        'specifications' => 'array',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'is_hot' => 'boolean',
        'is_active' => 'boolean',
        'rating_avg' => 'float',
    ];

    protected static function booted(): void
    {
        // With variants, the listing price is the first variant so cards, sorting and filters stay right.
        static::saving(function (Product $p) {
            $first = $p->variant_options[0] ?? null;
            if ($first) {
                $p->price = $first['price'];
                $p->sale_price = $first['sale'];
                if (! $p->unit) {
                    $p->unit = $first['label'];
                }
            }
            if ($p->subcategory_id && ($sub = Category::find($p->subcategory_id)) && $sub->parent_id) {
                $p->category_id = $sub->parent_id;
            }
        });
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews()
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->latest();
    }

    public function refreshRating(): void
    {
        $q = $this->reviews()->where('is_approved', true);
        $this->forceFill([
            'reviews_count' => $q->count(),
            'rating_avg' => round((float) $q->avg('rating'), 2),
        ])->saveQuietly();
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory()
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Products sold at wholesale: a wholesale price and a minimum quantity are set. */
    public function scopeWholesale(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('wholesale_price', '>', 0)->where('wholesale_min', '>', 0);
    }

    public function getIsWholesaleAttribute(): bool
    {
        return (float) $this->wholesale_price > 0 && (int) $this->wholesale_min > 0;
    }

    public function getWholesaleMinQtyAttribute(): int
    {
        return max((int) $this->wholesale_min, 1);
    }

    /** Products in a category or any of its sub-categories. */
    public function scopeInCategory(Builder $q, Category $category): Builder
    {
        return $category->parent_id
            ? $q->where('subcategory_id', $category->id)
            : $q->where('category_id', $category->id);
    }

    /**
     * Keyword search: every word must match the name, SKU, brand, unit,
     * description or category name. Results that start with the phrase rank first.
     */
    public function scopeSearch(Builder $q, string $term): Builder
    {
        $term = trim(preg_replace('/\s+/', ' ', $term));
        $stop = ['the', 'and', 'for', 'a', 'of', 'pure', 'best'];
        $words = array_values(array_filter(explode(' ', mb_strtolower($term)), fn ($w) => $w !== '' && ! in_array($w, $stop, true)));
        $words = array_slice($words ?: array_filter(explode(' ', mb_strtolower($term))), 0, 6);
        foreach ($words as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like))
                ->orWhereHas('subcategory', fn ($c) => $c->where('name', 'like', $like)));
        }
        if ($term !== '') {
            $q->orderByRaw('CASE WHEN name LIKE ? THEN 0 WHEN name LIKE ? THEN 1 ELSE 2 END', [addcslashes($term, '%_\\').'%', '%'.addcslashes($term, '%_\\').'%']);
        }
        return $q;
    }

    /** Price the customer pays right now (first variant when there are variants). */
    public function getFinalPriceAttribute(): float
    {
        return $this->on_sale ? (float) $this->sale_price : (float) $this->price;
    }

    public function getOnSaleAttribute(): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price > 0 && (float) $this->sale_price < (float) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        return $this->on_sale ? (int) round(100 - ($this->sale_price / $this->price * 100)) : 0;
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    /** Main image followed by gallery images. */
    public function getAllImagesAttribute(): array
    {
        return collect([$this->image])->merge($this->images->pluck('image'))->filter()->unique()->values()->all();
    }

    /**
     * Variant lines are "Label|price|sale price", for example "1 kg|1250|1120".
     * Returns [['label', 'price', 'sale', 'final', 'on_sale']].
     */
    public function getVariantOptionsAttribute(): array
    {
        return collect($this->variants ?? [])->map(function ($line) {
            [$label, $price, $sale] = array_pad(array_map('trim', explode('|', (string) $line)), 3, '');
            $price = (float) preg_replace('/[^\d.]/', '', $price);
            $sale = (float) preg_replace('/[^\d.]/', '', $sale);
            if ($label === '' || $price <= 0) {
                return null;
            }
            $onSale = $sale > 0 && $sale < $price;
            return ['label' => $label, 'price' => $price, 'sale' => $onSale ? $sale : null, 'final' => $onSale ? $sale : $price, 'on_sale' => $onSale];
        })->filter()->values()->all();
    }

    public function variant(?string $label): ?array
    {
        return collect($this->variant_options)->firstWhere('label', $label);
    }

    /** Unit price for a chosen variant (or the product price). */
    public function priceFor(?string $variant): float
    {
        return $this->variant($variant)['final'] ?? $this->final_price;
    }

    /** List price before any offer, for a chosen variant (or the product). */
    public function mrpFor(?string $variant): float
    {
        return $this->variant($variant)['price'] ?? (float) $this->price;
    }

    /**
     * Colour list entries may be "Name" or "Name|#hex". Returns [['name' => , 'hex' => ]].
     */
    public function getColorOptionsAttribute(): array
    {
        return collect($this->colors ?? [])->map(function ($c) {
            [$name, $hex] = array_pad(array_map('trim', explode('|', $c, 2)), 2, null);
            return ['name' => $name, 'hex' => $hex ?: color_hex($name)];
        })->filter(fn ($c) => $c['name'] !== '')->values()->all();
    }

    /** True when the card can add straight to the cart (no choice to make). */
    public function getQuickAddAttribute(): bool
    {
        return $this->in_stock && count($this->color_options) <= 1 && count($this->variant_options) <= 1;
    }
}
