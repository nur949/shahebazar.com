@if (section_on('home_reviews_show') && $testimonials->isNotEmpty())
    <section class="sw-sec reviews-band">
        <div class="wrap">
            <div class="sw-head">
                <h2 class="sw-title">Loved by families across Bangladesh</h2>
            </div>
            <div class="pslider" x-data="slider">
                <div class="ps-track" data-track>
                    @foreach ($testimonials as $t)
                        <figure class="quote-card">
                            @include('site.partials.stars', ['rating' => $t->rating])
                            <blockquote>{{ $t->quote }}</blockquote>
                            <figcaption>
                                <span class="qc-av">{{ initials($t->name) }}</span>
                                <span><strong>{{ $t->name }}</strong>@if ($t->location)<small>{{ $t->location }}</small>@endif</span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
                <button type="button" class="ps-arrow prev" x-on:click="prev" aria-label="Previous">{!! icon('chevron-left') !!}</button>
                <button type="button" class="ps-arrow next" x-on:click="next" aria-label="Next">{!! icon('chevron-right') !!}</button>
            </div>
        </div>
    </section>
@endif
