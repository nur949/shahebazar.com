@if (section_on('home_story_show'))
    <section class="section story">
        <div class="wrap"><div class="story-grid">
            <div class="story-media reveal">
                <img src="{{ media(setting('home_story_image')) ?: asset('uploads/brand/festival.jpg') }}" alt="" loading="lazy">
            </div>
            <div class="story-copy">
                <h2 class="title-lg">{!! accent(setting('home_story_title', 'A *royal bazaar* for every home')) !!}</h2>
                <p class="lead">{{ setting('home_story_text', 'From Sundarban honey and Padma hilsa to the latest gadgets, every item on Shahe Bazar is chosen, checked and packed with care, then brought to your door with cash on delivery.') }}</p>
                
                @if ($story)
                    <a href="{{ route('page', $story->slug) }}" class="btn btn-outline">Our story {!! icon('arrow-right', 'icon icon-end') !!}</a>
                @endif
            </div>
        </div></div>
    </section>
@endif
