@if ($topRated->isNotEmpty() || $bestsellers->isNotEmpty())
    <section class="section">
        <div class="wrap duo">
            @foreach ([['Top rated', $topRated, route('shop', ['sort' => 'rating'])], ['Best sellers', $bestsellers->isNotEmpty() ? $bestsellers : $featured, route('shop', ['sort' => 'popular'])]] as [$label, $list, $link])
                @if ($list->isNotEmpty())
                    <div class="duo-col">
                        <div class="sec-head"><h2 class="sec-title sm">{{ $label }}</h2><a href="{{ $link }}" class="link-arrow">See more {!! icon('arrow-right') !!}</a></div>
                        <div class="mini-list">
                            @foreach ($list->take(4) as $p)
                                <a href="{{ route('product', $p->slug) }}" class="mini-prod">
                                    <img src="{{ media($p->image) }}" alt="" loading="lazy">
                                    <span class="mp-text">
                                        <span class="mp-name">{{ $p->name }}</span>
                                        <span class="mp-unit">{{ $p->unit }}</span>
                                        <span class="mp-price"><strong>{{ money($p->final_price) }}</strong>@if ($p->on_sale)<del>{{ money($p->price) }}</del>@endif</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endif
