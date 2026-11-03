@php
    $title = $title ?? ($category?->name ?? 'All products');
    $heroKey = match (true) {
        request()->boolean('hot') => 'hot-deals',
        request()->boolean('sale') => 'offers',
        request('sort') === 'newest' => 'new-arrivals',
        request('sort') === 'popular' => 'best-sellers',
        default => 'shop',
    };
@endphp
<section class="shop-hero has-img" data-shop-hero>
    <img src="{{ asset('uploads/seed/heroes/'.$heroKey.'.jpg') }}" alt="" class="ph-img" loading="lazy">
    <div class="wrap shop-hero-inner">
        <div>
            <nav class="crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a><span>/</span>
                @if ($category)
                    @if ($category->parent)
                        <a href="{{ route('collection', $category->parent->slug) }}">{{ $category->parent->name }}</a><span>/</span>
                    @endif
                    <span>{{ $category->name }}</span>
                @else
                    <span>{{ $title }}</span>
                @endif
            </nav>
            <h1>{{ $title }}</h1>
            @if ($category && ($category->tagline || $category->description))
                <p>{{ $category->tagline ?: \Illuminate\Support\Str::limit($category->description, 140) }}</p>
            @elseif (! $category && ! request('q'))
                <p>Groceries, gadgets, fresh fish and meat, beauty and more. Cash on delivery across Bangladesh.</p>
            @endif
        </div>
    </div>
</section>
