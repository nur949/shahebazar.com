{{-- Subcategories of one category for the "Shop by category" cascade (loaded with AJAX, see megaMenu in ui.js). --}}
<ul class="cm-list">
    @foreach ($c->children as $s)
        <li data-sub-item="{{ $s->id }}" data-src="{{ $s->children_count ? route('menu.panel', [$s->slug, 'v' => 2]) : '' }}">
            <a href="{{ route('collection', $s->slug) }}">
                <span class="cm-name">{{ $s->name }}</span>
                @if ($s->children_count){!! icon('chevron-right', 'icon cm-chev') !!}@endif
            </a>
        </li>
    @endforeach
</ul>
