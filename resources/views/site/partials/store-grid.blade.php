<div class="store-grid">
    @foreach ($stores as $s)
        <article class="store-card reveal">
            @if ($s->image)<div class="store-media"><img src="{{ media($s->image) }}" alt="{{ $s->name }}" loading="lazy"></div>@endif
            <div class="store-body">
                <h3>{{ $s->name }}</h3>
                <div class="store-line">{!! icon('map-pin') !!}<span>{{ $s->address }}</span></div>
                @if ($s->hours)<div class="store-line">{!! icon('clock') !!}<span>{!! nl2br(e($s->hours)) !!}</span></div>@endif
                @if ($s->off_day)<div class="store-line">{!! icon('calendar') !!}<span>Closed: {{ $s->off_day }}</span></div>@endif
                @if ($s->phone)<div class="store-line">{!! icon('phone') !!}<a href="tel:{{ preg_replace('/[^\d+]/', '', $s->phone) }}">{{ $s->phone }}</a></div>@endif
                @if ($s->map_url)
                    <a href="{{ $s->map_url }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm store-btn">Get directions {!! icon('map-pin') !!}</a>
                @endif
            </div>
        </article>
    @endforeach
</div>
