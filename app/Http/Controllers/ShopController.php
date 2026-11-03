<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Slider;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public const SORTS = [
        'featured' => 'Recommended',
        'newest' => 'Newest',
        'price-asc' => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'popular' => 'Best selling',
        'discount' => 'Biggest discount',
        'rating' => 'Top rated',
    ];

    public function home()
    {
        // Below-the-fold sections load on scroll through homeSection(); only list the keys here.
        // Category sections alternate between a banner + carousel and a big picture + grid.
        $rows = section_on('home_rows_show')
            ? Category::active()->top()->where('show_on_home', true)->orderBy('sort_order')->pluck('slug')
                ->values()->map(fn ($s, $i) => ($i % 2 ? 'block-' : 'row-').$s)
            : collect();
        $sections = collect(['deals', 'new', 'picks'])->merge($rows);

        // A pair of category banners follows every product section.
        $lazy = collect(['mid']);
        foreach ($sections->values() as $i => $key) {
            $lazy->push($key)->push('promo-'.$i);
        }
        $lazy = $lazy->push('reviews')->values();

        $categories = Category::active()->top()->orderBy('sort_order')->orderBy('name')
            ->withCount(['children' => fn ($q) => $q->where('is_active', true)])->get(['id', 'name', 'slug', 'icon', 'image']);

        // One product photo per category for the tiles row (featured first).
        $covers = Product::active()->whereNotNull('image')->whereIn('category_id', $categories->pluck('id'))
            ->orderByDesc('is_featured')->orderBy('sort_order')->latest('id')
            ->get(['category_id', 'image'])->unique('category_id')->pluck('image', 'category_id');

        return view('site.home', [
            'sliders' => Slider::active()->get(),
            'categories' => $categories,
            'covers' => $covers,
            'lazy' => $lazy,
        ]);
    }

    /** AJAX: one category's subcategory column for the "Shop by category" cascade. Empty when it has none. */
    public function menuPanel(Category $category)
    {
        abort_unless($category->is_active, 404);
        $category->load(['children' => fn ($q) => $q->select('id', 'parent_id', 'name', 'slug')->withCount(['children' => fn ($c) => $c->where('is_active', true)])]);

        $html = $category->children->isEmpty() ? '' : view('site.partials.mega-panel', ['c' => $category])->render();

        return response()->json(['html' => $html])->header('Cache-Control', 'private, max-age=300');
    }

    /** AJAX: one home page section, rendered when it scrolls into view. Empty sections return no HTML. */
    public function homeSection(string $key)
    {
        $html = '';

        if ($key === 'deals' && section_on('flash_sale_show')) {
            $hot = Product::active()->where('is_hot', true)->where('stock', '>', 0)->with('category')->orderBy('sort_order')->latest('id')->take(16)->get();
            if ($hot->isNotEmpty()) {
                $tall = Banner::at('hero')->get()->first(fn ($b) => $b->image);
                $tabs = Category::whereIn('id', $hot->pluck('category_id')->unique())->orderBy('sort_order')->get(['id', 'name']);
                // Without a set end time the deals count down to midnight in Dhaka.
                $end = setting('flash_sale_ends_at') ? Carbon::parse(setting('flash_sale_ends_at'), 'Asia/Dhaka') : null;
                $flashEnd = $end && $end->isFuture() ? $end : now('Asia/Dhaka')->endOfDay();
                $html = view('site.home.deals', compact('hot', 'tall', 'tabs', 'flashEnd'))->render();
            }
        } elseif ($key === 'new') {
            $newest = Product::active()->with('category')->orderByDesc('is_new')->latest('id')->take(12)->get();
            $html = $newest->isNotEmpty() ? view('site.home.grid', [
                'title' => 'New Arrivals', 'link' => route('shop', ['sort' => 'newest']), 'products' => $newest,
            ])->render() : '';
        } elseif ($key === 'picks' && section_on('home_featured_show')) {
            $featured = Product::active()->where('is_featured', true)->with('category')->orderBy('sort_order')->latest('id')->take(12)->get();
            $html = $featured->isNotEmpty() ? view('site.home.picks', compact('featured'))->render() : '';
        } elseif ($key === 'mid') {
            $midBanners = Banner::at('middle')->take(3)->get();
            $html = $midBanners->isNotEmpty() ? view('site.home.mid', compact('midBanners'))->render() : '';
        } elseif (preg_match('/^(row|block)-([a-z0-9-]+)$/', $key, $m) && section_on('home_rows_show')) {
            $row = Category::active()->top()->where('slug', $m[2])->first();
            if ($row) {
                // Carousel rows show 12. Blocks show a grid of 8 plus a cover, or a carousel when the category has more.
                $row->setRelation('homeProducts', Product::active()->where('category_id', $row->id)->with('category')
                    ->orderByDesc('is_featured')->orderBy('sort_order')->latest('id')->take($m[1] === 'row' ? 12 : 16)->get());
                $html = $row->homeProducts->isNotEmpty() ? view('site.home.'.$m[1], compact('row'))->render() : '';
            }
        } elseif (preg_match('/^promo-(\d+)$/', $key, $m)) {
            $promos = $this->promoPair((int) $m[1]);
            $html = count($promos) === 2 ? view('site.home.promo', compact('promos'))->render() : '';
        } elseif ($key === 'story' && section_on('home_story_show')) {
            $story = Page::where('slug', 'about-us')->where('is_active', true)->first();
            $html = view('site.home.story', compact('story'))->render();
        } elseif ($key === 'duo') {
            $topRated = Product::active()->where('reviews_count', '>', 0)->orderByDesc('rating_avg')->orderByDesc('reviews_count')->take(4)->get();
            $bestsellers = Product::active()->where('sold', '>', 0)->orderByDesc('sold')->take(4)->get();
            $featured = $bestsellers;
            $html = ($topRated->isNotEmpty() || $bestsellers->isNotEmpty()) ? view('site.home.duo', compact('topRated', 'bestsellers', 'featured'))->render() : '';
        } elseif ($key === 'reviews' && section_on('home_reviews_show')) {
            $testimonials = Testimonial::active()->take(9)->get();
            $html = $testimonials->isNotEmpty() ? view('site.home.reviews', compact('testimonials'))->render() : '';
        }

        return response()->json(['html' => $html])->header('Cache-Control', 'private, max-age=60');
    }

    /**
     * Two categories for the n-th banner pair, cycling through every category that has a photo
     * (its banner, else a featured product). Cached as plain arrays for ten minutes.
     */
    protected function promoPair(int $n): array
    {
        $cats = Cache::remember('home_promo_categories', 600, function () {
            $cats = Category::active()->top()->orderBy('sort_order')->get(['id', 'name', 'slug', 'tagline', 'banner']);
            $covers = Product::active()->whereNotNull('image')->whereIn('category_id', $cats->pluck('id'))
                ->orderByDesc('is_featured')->orderBy('sort_order')->latest('id')
                ->get(['category_id', 'image'])->unique('category_id')->pluck('image', 'category_id');

            return $cats->map(fn ($c) => [
                'name' => $c->name, 'slug' => $c->slug, 'tagline' => $c->tagline,
                'image' => $c->banner ?: ($covers[$c->id] ?? null),
            ])->filter(fn ($c) => $c['image'])->values()->all();
        });

        $count = count($cats);
        if ($count < 2) {
            return [];
        }
        $start = ($n * 2) % $count;

        return [$cats[$start], $cats[($start + 1) % $count]];
    }

    public function shop(Request $request, ?string $slug = null)
    {
        $category = $slug ? Category::where('slug', $slug)->where('is_active', true)->with(['parent', 'children'])->firstOrFail() : null;

        $query = Product::active()->with('category');
        if ($category) {
            $query->inCategory($category);
        }
        if ($q = mb_substr(trim((string) $request->get('q')), 0, 60)) {
            $query->search($q);
        }
        if ($brand = $request->get('brand')) {
            $query->where('brand', $brand);
        }
        if ($request->filled('min')) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), price) >= ?', [(float) $request->get('min')]);
        }
        if ($request->filled('max')) {
            $query->whereRaw('COALESCE(NULLIF(sale_price, 0), price) <= ?', [(float) $request->get('max')]);
        }
        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }
        if ($request->boolean('sale')) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')->where('sale_price', '>', 0);
        }
        if ($request->boolean('hot')) {
            $query->where('is_hot', true);
        }

        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : 'featured';
        match ($sort) {
            'newest' => $query->latest('id'),
            'price-asc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) asc'),
            'price-desc' => $query->orderByRaw('COALESCE(NULLIF(sale_price, 0), price) desc'),
            'popular' => $query->orderByDesc('sold')->orderByDesc('views'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('reviews_count'),
            'discount' => $query->orderByRaw('CASE WHEN sale_price > 0 AND sale_price < price THEN (price - sale_price) / price ELSE 0 END desc'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->latest('id'),
        };

        $products = $query->paginate(20)->withQueryString();
        $title = $this->title($category, $request);

        // AJAX filtering, sorting and "load more".
        if ($request->ajax() || $request->boolean('ajax')) {
            $products->appends(['ajax' => null]);
            return response()->json([
                'html' => view('site.partials.product-grid', ['products' => $products, 'bare' => $products->currentPage() > 1])->render(),
                'total' => $products->total(),
                'next' => $products->nextPageUrl(),
                'label' => $products->total().' '.Str::plural('product', $products->total()),
                'hero' => view('site.partials.shop-hero', ['category' => $category, 'title' => $title])->render(),
                'active' => view('site.partials.shop-active')->render(),
                'title' => ($category?->meta_title ?: $title).' | '.setting('site_name', 'Shahe Bazar'),
            ]);
        }

        // Brand facet within the current category.
        $brands = Product::active()->when($category, fn ($q) => $q->inCategory($category))
            ->whereNotNull('brand')->where('brand', '!=', '')
            ->selectRaw('brand, COUNT(*) c')->groupBy('brand')->orderByDesc('c')->take(12)->pluck('c', 'brand');

        $top = $category ? ($category->parent ?: $category) : null;

        return view('site.shop', [
            'category' => $category,
            'top' => $top,
            'title' => $title,
            'products' => $products,
            'categories' => Category::active()->top()->orderBy('sort_order')->orderBy('name')->withCount(['products' => fn ($q) => $q->active()])->get(),
            'subs' => $top ? $top->children()->withCount(['subProducts' => fn ($q) => $q->active()])->get() : collect(),
            'brands' => $brands,
            'sorts' => self::SORTS,
            'sort' => $sort,
            'banner' => $category ? null : Banner::at('shop')->first(),
        ]);
    }

    protected function title(?Category $category, Request $request): string
    {
        if ($category) {
            return $category->name;
        }
        if ($q = trim((string) $request->get('q'))) {
            return 'Results for "'.Str::limit($q, 40).'"';
        }
        if ($request->boolean('hot')) {
            return 'Hot deals';
        }
        if ($request->boolean('sale')) {
            return 'Offers';
        }
        return match ($request->get('sort')) {
            'newest' => 'New arrivals',
            'popular' => 'Best sellers',
            default => 'All products',
        };
    }

    public function product(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->with(['category', 'subcategory', 'images'])->firstOrFail();
        $product->increment('views');


        $reviews = $product->approvedReviews()->take(20)->get();
        $breakdown = $product->approvedReviews()->selectRaw('rating, COUNT(*) c')->groupBy('rating')->pluck('c', 'rating');

        return view('site.product', compact('product', 'reviews', 'breakdown'));
    }

    /** AJAX: product cards for one home page category row tab (category or sub-category). */
    public function row(string $slug)
    {
        $category = Category::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $products = Product::active()->inCategory($category)->with('category')
            ->orderByDesc('is_featured')->orderBy('sort_order')->latest('id')->take(8)->get();
        return response()->json([
            'html' => view('site.partials.product-grid', ['products' => $products, 'bare' => true])->render(),
            'count' => $products->count(),
        ]);
    }

    /** AJAX: "You may also like" row for a product page (same sub-category, then category). */
    public function related(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();
        $products = Product::active()->where('id', '!=', $product->id)->with('category')
            ->when($product->subcategory_id, fn ($q) => $q->orderByRaw('subcategory_id = ? desc', [$product->subcategory_id]))
            ->when($product->category_id, fn ($q) => $q->orderByRaw('category_id = ? desc', [$product->category_id]))
            ->orderByDesc('is_featured')->latest('id')->take(10)->get();
        $html = $products->isEmpty() ? '' : view('site.partials.related', compact('product', 'products'))->render();
        return response()->json(['html' => $html]);
    }

    /** AJAX: compact product view for the quick view modal. */
    public function quick(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->with(['category', 'images'])->firstOrFail();
        return view('site.partials.quick-view', compact('product'));
    }

    /** AJAX: cards for a list of product ids (wishlist and recently viewed). */
    public function byIds(Request $request)
    {
        $ids = collect(explode(',', (string) $request->get('ids')))->map(fn ($i) => (int) $i)->filter()->unique()->take(40);
        $products = Product::active()->with('category')->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => $ids->search($p->id))->values();
        return response()->json([
            'html' => view('site.partials.product-grid', ['products' => $products, 'bare' => true])->render(),
            'count' => $products->count(),
        ]);
    }

    public function wishlist()
    {
        return view('site.wishlist');
    }

    /** Live search suggestions for the header search box. */
    public function suggest(Request $request)
    {
        $q = mb_substr(trim((string) $request->get('q')), 0, 60);
        if (mb_strlen($q) < 2) {
            return response()->json(['products' => [], 'collections' => [], 'total' => 0]);
        }
        $base = Product::active()->search($q);
        $total = (clone $base)->count();
        $products = $base->with('category')->orderByDesc('sold')->take(6)->get()
            ->map(fn ($p) => [
                'name' => $p->name,
                'url' => route('product', $p->slug),
                'image' => media($p->image),
                'price' => money($p->final_price),
                'old_price' => $p->on_sale ? money($p->price) : null,
                'category' => $p->unit ?: $p->category?->name,
                'in_stock' => $p->in_stock,
            ]);
        $like = '%'.addcslashes($q, '%_\\').'%';
        $collections = Category::active()->where('name', 'like', $like)->with('parent')->take(5)->get()
            ->map(fn ($c) => ['name' => $c->parent ? $c->parent->name.' / '.$c->name : $c->name, 'url' => route('collection', $c->slug), 'count' => $c->parent ? $c->subProducts()->active()->count() : $c->products()->active()->count()]);
        return response()->json([
            'products' => $products,
            'collections' => $collections,
            'total' => $total,
            'all' => route('shop', ['q' => $q]),
        ]);
    }
}
