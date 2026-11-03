@if (section_on('flash_sale_show') && $hot->isNotEmpty())
    <section class="sw-sec">
        <div class="wrap">
            <div class="sw-hh {{ $tall ? '' : 'no-ban' }}" x-data="tabFilter">
                @if ($tall)
                    <a href="{{ $tall->url ?: route('shop', ['hot' => 1]) }}" class="sw-hh-ban" aria-label="{{ plain($tall->title) }}">
                        <img src="{{ media($tall->image) }}" alt="{{ plain($tall->title) }}" loading="lazy">
                    </a>
                @endif
                <div class="sw-hh-panel">
                    <div class="sw-hh-head">
                        <h2>{{ setting('flash_sale_title', 'HAPPY HOUR!!!') }}</h2>
                        <div class="sw-cd" x-data="countdown" data-end="{{ $flashEnd->toIso8601String() }}" x-show="running" aria-label="Offer ends in">
                            <span><b x-text="days">00</b><small>DAYS</small></span>
                            <span><b x-text="hours">00</b><small>HOURS</small></span>
                            <span><b x-text="minutes">00</b><small>MINUTES</small></span>
                            <span><b x-text="seconds">00</b><small>SECONDS</small></span>
                            <em>Left</em>
                        </div>
                        @if ($tabs->count() > 1)
                            <div class="sw-hh-tabs" role="group" aria-label="Filter deals">
                                <button type="button" class="active" data-filter="" aria-pressed="true">All</button>
                                @foreach ($tabs as $t)
                                    <button type="button" data-filter="{{ $t->id }}" aria-pressed="false">{{ $t->name }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @include('site.partials.product-slider', ['products' => $hot])
                </div>
            </div>
        </div>
    </section>
@endif
