@if (section_on('home_featured_show') && $featured->isNotEmpty())
    <section class="sw-finds">
        <div class="wrap">
            <h2>{{ \Illuminate\Support\Str::upper(setting('home_featured_title', "Today's Featured Finds")) }}</h2>
            @include('site.partials.product-slider', ['products' => $featured])
        </div>
    </section>
@endif
