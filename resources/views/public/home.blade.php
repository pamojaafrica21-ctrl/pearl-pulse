@extends('layouts.public')

@section('title', config('app.name').' — Private journeys into Africa’s wild heart')
@section('meta_description', 'Private, tailor-made safari journeys across Uganda, Rwanda, Kenya and Tanzania — gorilla trekking, the Great Migration and more, designed by local specialists.')

@section('content')
@php
    $slideCount = count($heroSlides);
    $heroDuration = 8000;
    $trustItems = $trustItems ?? [];
    if ($trustItems === []) {
        $trustItems = [
            ['title' => 'Gorilla trekking'],
            ['title' => 'The Great Migration'],
            ['title' => 'Iconic experiences across Kenya, Tanzania & Uganda'],
        ];
    }
    $defaultPillars = [
        ['title' => 'Private by design', 'text' => 'Your vehicle, your pace, your group — never a shared seat sale. Days unfold around how you want to travel, not a fixed departure list.'],
        ['title' => 'Local knowledge', 'text' => 'Uganda-based specialists with deep East Africa relationships — parks, camps, and guides we trust to read the land and look after you.'],
        ['title' => 'Seamless logistics', 'text' => 'Gorilla permits, lodge holds, transfers, and timing handled end to end, so you arrive ready to look up — not down at a checklist.'],
        ['title' => 'Conservation-minded', 'text' => 'Travel that supports communities and wild places: permits that fund protection, local employment, and routes that keep impact light.'],
        ['title' => 'Honest counsel', 'text' => 'We say no when a trip does not fit, and reshape when it can — clear advice on seasons, pace, and what is worth the journey.'],
    ];
    $pillars = ($homePillars ?? []) !== [] ? $homePillars : $defaultPillars;
    $bandPanels = $destinationPanels->reject(fn ($panel) => $panel['key'] === 'multi')->values();
    $platformReviewList = $platformReviews['reviews'] ?? [];
    $hasPlatformReviews = $platformReviewList !== [];
@endphp

{{-- 1. Hero --}}
<section
    class="pp-hero"
    x-data="{
        index: 0,
        count: {{ $slideCount }},
        timer: null,
        duration: {{ $heroDuration }},
        next() { this.index = (this.index + 1) % this.count; this.restart() },
        prev() { this.index = (this.index - 1 + this.count) % this.count; this.restart() },
        go(i) { this.index = i; this.restart() },
        restart() {
            clearInterval(this.timer);
            if (this.count > 1) {
                this.timer = setInterval(() => { this.index = (this.index + 1) % this.count }, this.duration);
            }
        }
    }"
    x-init="restart()"
>
    @foreach($heroSlides as $i => $slide)
        <div
            class="pp-hero__slide"
            x-show="index === {{ $i }}"
            x-transition:enter="transition ease-out duration-700"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-700"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @if($i !== 0) x-cloak @endif
        >
            @php
                $youtubeEmbed = \App\Support\VideoUrl::youtubeEmbedUrl($slide['video_url'] ?? null);
                $youtubePoster = \App\Support\VideoUrl::youtubePosterUrl($slide['video_url'] ?? null);
            @endphp
            @if($youtubeEmbed)
                <div class="hero-youtube absolute inset-0 overflow-hidden" aria-hidden="true">
                    @if($youtubePoster)
                        <img
                            src="{{ $youtubePoster }}"
                            alt="{{ $slide['headline'] ?: ($slide['label'] ?: 'Pearl Pulse Safaris private safari') }}"
                            class="absolute inset-0 h-full w-full object-cover scale-105"
                            decoding="async"
                            @if($i === 0) fetchpriority="high" @else loading="lazy" @endif
                        >
                    @endif
                    <iframe
                        class="hero-youtube__frame"
                        x-bind:src="index === {{ $i }} ? @js($youtubeEmbed) : ''"
                        title="{{ $slide['headline'] ?: ($slide['label'] ?: 'Pearl Pulse Safaris') }}"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen
                    ></iframe>
                </div>
            @elseif(!empty($slide['video_url']))
                <video
                    class="absolute inset-0 h-full w-full object-cover scale-105"
                    muted
                    loop
                    playsinline
                    autoplay
                    preload="{{ $i === 0 ? 'metadata' : 'none' }}"
                    poster="{{ $slide['image_url'] }}"
                    x-bind:autoplay="index === {{ $i }}"
                    x-init="$watch('index', (value) => {
                        if (value === {{ $i }}) { $el.play?.().catch(() => {}); }
                        else { $el.pause?.(); }
                    })"
                >
                    <source
                        x-bind:src="index === {{ $i }} ? @js($slide['video_url']) : ''"
                        type="video/mp4"
                    >
                </video>
            @elseif(!empty($slide['image_url']))
                <img
                    src="{{ $slide['image_url'] }}"
                    alt="{{ $slide['headline'] ?: ($slide['label'] ?: 'Pearl Pulse Safaris private safari') }}"
                    class="absolute inset-0 h-full w-full object-cover scale-105"
                    decoding="async"
                    @if($i === 0) fetchpriority="high" @else loading="lazy" @endif
                >
            @endif
        </div>
    @endforeach
    <div class="pp-hero__veil" aria-hidden="true"></div>

    <div class="pp-hero__inner">
        <div class="pp-hero__copy">
            {{-- One stable H1 for the page; slide titles below are presentational so the H1 never changes with the carousel. --}}
            <h1 class="sr-only">Pearl Pulse Safaris — private safari journeys across Uganda, Rwanda, Kenya and Tanzania</h1>
            @foreach($heroSlides as $i => $slide)
                <div x-show="index === {{ $i }}" @if($i !== 0) x-cloak @endif>
                    <p class="pp-hero__title">{{ $slide['headline'] ?: "Private journeys into Africa's wild heart" }}</p>
                    @if(!empty($slide['tagline']))
                        <p class="pp-hero__tagline">{{ $slide['tagline'] }}</p>
                    @endif
                </div>
            @endforeach

            @if($slideCount > 1)
                <div class="home-hero__meta fade-up" style="animation-delay: 0.28s">
                    <div class="home-hero__now">
                        <p class="home-hero__now-label" x-text="labels[index]"></p>
                        <div class="hero-progress mt-2.5" style="--hero-duration: {{ $heroDuration }}ms">
                            <span :key="index"></span>
                        </div>
                    </div>
                </div>
            @elseif($slideCount === 1)
                <div class="home-hero__meta fade-up" style="animation-delay: 0.28s">
                    <div class="home-hero__now">
                        <p class="home-hero__now-label">{{ $heroSlides[0]['label'] ?: 'Pearl Pulse Safaris' }}</p>
                    </div>
                </div>
            @endif
        </div>
        <div class="pp-hero__actions">
            <a href="{{ route('journeys.finder') }}" class="pp-btn pp-btn--light">Find your journey</a>
        </div>
        @if($slideCount > 1)
            <div class="pp-hero__controls">
                <div class="pp-hero__dots" role="tablist" aria-label="Hero slides">
                    @foreach($heroSlides as $i => $slide)
                        <button type="button" class="pp-hero__dot" :class="{ 'is-active': index === {{ $i }} }" @click="go({{ $i }})" aria-label="Slide {{ $i + 1 }}"></button>
                    @endforeach
                </div>
                <div class="home-hero__nav">
                    <button type="button" @click="prev()" class="home-hero__nav-btn" aria-label="Previous slide">‹</button>
                    <button type="button" @click="next()" class="home-hero__nav-btn" aria-label="Next slide">›</button>
                </div>
            </div>
        @endif
    </div>

    <div class="pp-hero__strip">
        <p>{{ collect($trustItems)->pluck('title')->filter()->take(3)->join(' · ') }}</p>
    </div>
</section>

{{-- 2. Intro --}}
@if($homeIntroHeading || $homeIntroBody)
<section class="pp-section pp-intro">
    <div class="pp-wrap pp-intro__grid reveal">
        <div class="pp-intro__copy">
            @if($homeIntroEyebrow)
                <p class="pp-eyebrow">{{ $homeIntroEyebrow }}</p>
            @endif
            @if($homeIntroHeading)
                <h2 class="pp-title">{{ $homeIntroHeading }}</h2>
            @endif
            @if($homeIntroBody)
                <p class="pp-lead whitespace-pre-line">{{ $homeIntroBody }}</p>
            @endif
            <a href="{{ route('about') }}" class="pp-link">Discover Pearl Pulse</a>
        </div>
        <figure class="pp-intro__media">
            @if($homeIntroImage)
                <img src="{{ $homeIntroImage }}" alt="Pearl Pulse Safaris guide with guests on a private safari in East Africa" loading="lazy" decoding="async">
            @endif
        </figure>
    </div>
</section>
@endif

{{-- 3. Experiences --}}
@if($experiences->isNotEmpty())
<section class="pp-section pp-experiences">
    <div class="pp-wrap reveal">
        <div class="pp-center">
            <h2 class="pp-title">{{ $experiencesHeading }}</h2>
        </div>
    </div>

    <div class="pp-experiences__wrap" data-card-scroller-wrap>
        <div class="pp-scroller" data-card-scroller data-manual aria-label="Experiences">
            <div class="pp-scroller__track" data-card-scroller-track>
                @foreach($experiences as $experience)
                    <a href="{{ route('experiences.show', $experience) }}" class="pp-exp-card" data-card-scroller-item>
                        <div class="pp-exp-card__media">
                            @if($experience->coverUrl())
                                <img src="{{ $experience->coverThumbUrl() ?: $experience->coverUrl() }}" alt="{{ $experience->name }}" loading="lazy" decoding="async">
                            @endif
                        </div>
                        <div class="pp-exp-card__body">
                            <div>
                                <h3>{{ $experience->name }}</h3>
                                @if($experience->teaser)
                                    <p>{{ $experience->teaser }}</p>
                                @endif
                            </div>
                            <span class="pp-btn pp-btn--light pp-btn--small">Explore</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
        <button type="button" class="pp-arrow pp-arrow--prev" data-card-scroller-prev aria-label="Previous experiences">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </button>
        <button type="button" class="pp-arrow pp-arrow--next" data-card-scroller-next aria-label="Next experiences">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </button>
    </div>
</section>
@endif

{{-- 4. Destinations --}}
@if($bandPanels->isNotEmpty())
<section class="pp-destinations" x-data="{ active: '{{ $bandPanels->first()['key'] }}' }" aria-labelledby="home-destinations-heading">
    <div class="pp-wrap pp-destinations__intro reveal">
        <div class="pp-center">
            <h2 id="home-destinations-heading" class="pp-title">{{ $destinationsHeading }}</h2>
        </div>
    </div>
    <div class="pp-wrap pp-destinations__frame">
        <div class="pp-destinations__row">
            @foreach($bandPanels as $panel)
                <div
                    class="pp-dest pp-dest--{{ $loop->iteration }}"
                    :class="{ 'is-active': active === '{{ $panel['key'] }}' }"
                    tabindex="0"
                    @mouseenter="active = '{{ $panel['key'] }}'"
                    @focus="active = '{{ $panel['key'] }}'"
                    @click="active = '{{ $panel['key'] }}'"
                >
                    @if(!empty($panel['image']))
                        <img src="{{ $panel['image'] }}" alt="{{ $panel['label'] }} safari landscape" loading="lazy" decoding="async">
                    @endif
                    <div class="pp-dest__shade" aria-hidden="true"></div>
                    <div class="pp-dest__copy">
                        <h3 class="pp-dest__name">{{ $panel['label'] }}</h3>
                        <div class="pp-dest__more">
                            <p class="pp-dest__places">{{ $panel['items']->pluck('title')->join(' · ') }}</p>
                            <a href="{{ $panel['href'] }}" class="pp-btn pp-btn--light pp-btn--small">{{ $panel['explore'] }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 5. Sample itineraries --}}
@if($journeys->isNotEmpty())
<section class="pp-section pp-itineraries">
    <div class="pp-wrap pp-itineraries__intro reveal">
        <p class="pp-eyebrow">Sample itineraries</p>
        <h2 class="pp-title">Begin from a journey, then make it yours.</h2>
    </div>

    <div class="pp-itineraries__rail" data-card-scroller-wrap>
        <div class="pp-scroller pp-itineraries__scroller" data-card-scroller data-manual aria-label="Sample itineraries">
            <div class="pp-scroller__track" data-card-scroller-track>
                @foreach($journeys as $journey)
                    @php
                        $daysPart = $journey->days
                            ? $journey->days.' days'
                            : ($journey->duration_label ?: null);
                        $cardMeta = collect([$daysPart, 'Private'])->filter()->implode(' • ');
                        $cardRoute = collect($journey->routeStops())->pluck('name')->filter()->implode(' • ');
                        if ($cardRoute === '') {
                            $cardRoute = $journey->destinations->pluck('name')->filter()->implode(' • ');
                        }
                        if ($cardRoute === '') {
                            $cardRoute = $journey->countries->pluck('name')->filter()->implode(' • ');
                        }
                        $cardSeason = $journey->seasonLabel();
                        if ($cardSeason) {
                            $cardSeason = str_replace(' · ', ' — ', $cardSeason);
                        }
                        $cardBadge = $journey->is_signature ? 'Signature journey' : 'Private journey';
                        $cardHref = route('journeys.show', $journey);
                        $cardCover = $journey->coverUrl();
                    @endphp
                    <article class="pp-icard" data-card-scroller-item>
                        <a href="{{ $cardHref }}" class="pp-icard__media">
                            @if($cardCover)
                                <img src="{{ $journey->coverThumbUrl() ?: $cardCover }}" alt="{{ $journey->name }}" loading="lazy" decoding="async">
                            @endif
                            <span class="pp-icard__mark" aria-hidden="true">
                                <svg viewBox="0 0 32 32" width="18" height="18" fill="none">
                                    <circle cx="16" cy="16" r="5.5" stroke="currentColor" stroke-width="1.6"/>
                                    <circle cx="16" cy="16" r="1.6" fill="currentColor"/>
                                    <path d="M16 4.5v3.2M16 24.3v3.2M4.5 16h3.2M24.3 16h3.2M8.2 8.2l2.3 2.3M21.5 21.5l2.3 2.3M8.2 23.8l2.3-2.3M21.5 10.5l2.3-2.3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                                </svg>
                            </span>
                        </a>
                        <div class="pp-icard__body">
                            <h3 class="pp-icard__title">
                                <a href="{{ $cardHref }}">{{ $journey->name }}</a>
                            </h3>
                            @if($cardSeason)
                                <p class="pp-icard__season">{{ $cardSeason }}</p>
                            @endif
                            <p class="pp-icard__meta">{{ $cardMeta }}</p>
                            <span class="pp-icard__badge">
                                <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" fill="currentColor">
                                    <path d="M21.4 11.6 12.4 2.6a1.5 1.5 0 0 0-1.1-.4H4.5A1.5 1.5 0 0 0 3 3.7v6.8c0 .4.2.8.4 1.1l9 9a1.5 1.5 0 0 0 2.1 0l6.9-6.9a1.5 1.5 0 0 0 0-2.1ZM7.6 8.4a1.4 1.4 0 1 1 0-2.8 1.4 1.4 0 0 1 0 2.8Z"/>
                                </svg>
                                {{ $cardBadge }}
                            </span>
                            @if($journey->teaser)
                                <p class="pp-icard__teaser">{{ $journey->teaser }}</p>
                            @endif
                            @if($cardRoute)
                                <div class="pp-icard__itinerary">
                                    <p class="pp-icard__itinerary-label">Itinerary</p>
                                    <p class="pp-icard__route">{{ $cardRoute }}</p>
                                </div>
                            @endif
                            <a href="{{ $cardHref }}" class="pp-btn pp-btn--dark pp-btn--small pp-icard__cta" aria-label="View {{ $journey->name }}">View journey</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
        <button type="button" class="pp-arrow pp-arrow--prev" data-card-scroller-prev aria-label="Previous itineraries">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </button>
        <button type="button" class="pp-arrow pp-arrow--next" data-card-scroller-next aria-label="Next itineraries">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </button>
    </div>

    <div class="pp-wrap pp-itineraries__cta">
        <a href="{{ route('journeys.index') }}" class="pp-btn pp-btn--dark">All journeys</a>
    </div>
</section>
@endif

{{-- 6. Why Pearl Pulse --}}
@php
    $whyBackground = $whyImage ?: (($whyTileImages ?? collect())->first());
@endphp
<section class="pp-section pp-section--dark pp-why">
    @if($whyBackground)
        <div class="pp-why__media" aria-hidden="true">
            <img src="{{ $whyBackground }}" alt="" loading="lazy" decoding="async">
        </div>
    @endif
    <div class="pp-why__veil" aria-hidden="true"></div>

    <div class="pp-wrap pp-why__head reveal">
        <p class="pp-eyebrow pp-eyebrow--light">Why Pearl Pulse</p>
        <h2 class="pp-title pp-title--light">What sets a private journey apart</h2>
        <a href="{{ route('about') }}" class="pp-btn pp-btn--light pp-why__cta">
            Read our story
            <span aria-hidden="true">&nearr;</span>
        </a>
    </div>

    <div class="pp-why__wrap" data-card-scroller-wrap>
        <div class="pp-scroller" data-card-scroller data-manual aria-label="Why Pearl Pulse">
            <div class="pp-scroller__track" data-card-scroller-track>
                @foreach(array_slice($pillars, 0, 5) as $pillar)
                    <article class="pp-tile" data-card-scroller-item>
                        <h3>{{ $pillar['title'] }}</h3>
                        @if(!empty($pillar['text']))
                            <p>{{ $pillar['text'] }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
        <button type="button" class="pp-arrow pp-arrow--prev" data-card-scroller-prev aria-label="Previous reasons">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"/>
            </svg>
        </button>
        <button type="button" class="pp-arrow pp-arrow--next" data-card-scroller-next aria-label="Next reasons">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </button>
    </div>
</section>

{{-- 8. Guest voices --}}
@if($hasPlatformReviews || $reviews->isNotEmpty())
<section class="pp-section pp-voices">
    <div class="pp-wrap">
        <div class="pp-voices__head reveal">
            <h2 class="pp-voices__heading">Our Guests Reviews</h2>
        </div>

        @if($hasPlatformReviews)
            <div class="pp-voices__platforms reveal">
                @foreach(['google' => 'Google', 'tripadvisor' => 'Tripadvisor'] as $key => $label)
                    @if(!empty($platformReviews[$key]))
                        @php $platform = $platformReviews[$key]; @endphp
                        <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer" class="pp-voices__platform">
                            <x-platform-logo :platform="$label" :size="20" />
                            <span>{{ $label }}</span>
                            @if($platform['rating'] !== null)
                                <x-review-stars :rating="$platform['rating']" />
                                <strong>{{ number_format($platform['rating'], 1) }}</strong>
                            @endif
                            @if($platform['count'] !== null)
                                <span class="pp-voices__count">{{ number_format($platform['count']) }} reviews</span>
                            @endif
                        </a>
                    @endif
                @endforeach
            </div>

            <div
                class="gr-carousel reveal"
                x-data="{
                    progress: 0,
                    thumbWidth: 35,
                    update() {
                        const el = this.$refs.track;
                        if (!el) return;
                        const max = el.scrollWidth - el.clientWidth;
                        this.thumbWidth = el.scrollWidth > 0 ? Math.max(18, Math.min(100, (el.clientWidth / el.scrollWidth) * 100)) : 100;
                        this.progress = max > 0 ? (el.scrollLeft / max) * (100 - this.thumbWidth) : 0;
                    },
                    seek(e) {
                        const el = this.$refs.track;
                        const bar = this.$refs.bar;
                        if (!el || !bar) return;
                        const rect = bar.getBoundingClientRect();
                        const ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                        el.scrollTo({ left: ratio * (el.scrollWidth - el.clientWidth), behavior: 'smooth' });
                    }
                }"
                x-init="$nextTick(() => update()); window.addEventListener('resize', () => update())"
            >
                <div class="gr-carousel__track" x-ref="track" @scroll.passive="update()">
                    @foreach($platformReviewList as $review)
                        <div class="gr-carousel__item">
                            <x-guest-review-card
                                :author="$review['author']"
                                :avatar="$review['avatar'] ?? null"
                                :date="$review['date'] ?? ''"
                                :rating="$review['rating'] ?? null"
                                :title="$review['title'] ?? ''"
                                :text="$review['text'] ?? ''"
                                :url="$review['url'] ?? ''"
                                :platform="$review['platform'] ?? null"
                                :photos="$review['photos'] ?? []"
                                :verified="true"
                                :clamp="true"
                            />
                        </div>
                    @endforeach
                </div>

                @if(count($platformReviewList) > 1)
                    <div class="gr-progress" x-ref="bar" @click="seek($event)" role="presentation">
                        <span class="gr-progress__thumb" :style="`left: ${progress}%; width: ${thumbWidth}%`"></span>
                    </div>
                @endif
            </div>
        @else
            <div
                class="gr-carousel reveal"
                x-data="{
                    progress: 0,
                    thumbWidth: 35,
                    update() {
                        const el = this.$refs.track;
                        if (!el) return;
                        const max = el.scrollWidth - el.clientWidth;
                        this.thumbWidth = el.scrollWidth > 0 ? Math.max(18, Math.min(100, (el.clientWidth / el.scrollWidth) * 100)) : 100;
                        this.progress = max > 0 ? (el.scrollLeft / max) * (100 - this.thumbWidth) : 0;
                    },
                    seek(e) {
                        const el = this.$refs.track;
                        const bar = this.$refs.bar;
                        if (!el || !bar) return;
                        const rect = bar.getBoundingClientRect();
                        const ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                        el.scrollTo({ left: ratio * (el.scrollWidth - el.clientWidth), behavior: 'smooth' });
                    }
                }"
                x-init="$nextTick(() => update()); window.addEventListener('resize', () => update())"
            >
                <div class="gr-carousel__track" x-ref="track" @scroll.passive="update()">
                    @foreach($reviews as $review)
                        <div class="gr-carousel__item">
                            <x-guest-review-card
                                :author="$review->guest_name"
                                :avatar="$review->coverThumbUrl() ?: $review->coverUrl()"
                                :date="$review->guest_country ?? ''"
                                :rating="5"
                                :title="$review->journey?->name ?? ''"
                                :text="$review->quote"
                                :url="$review->journey ? route('journeys.show', $review->journey) : route('reviews.index')"
                                :verified="false"
                                :clamp="true"
                            />
                        </div>
                    @endforeach
                </div>

                @if($reviews->count() > 1)
                    <div class="gr-progress" x-ref="bar" @click="seek($event)" role="presentation">
                        <span class="gr-progress__thumb" :style="`left: ${progress}%; width: ${thumbWidth}%`"></span>
                    </div>
                @endif
            </div>
        @endif

        <div class="pp-voices__actions reveal">
            <a href="{{ route('reviews.index') }}" class="pp-link pp-link--small">Read all guest reviews</a>
        </div>
    </div>
</section>
@endif

{{-- 9. Specialist journeys — mosaic: 3 tall + 2 wide --}}
@if($specialists->isNotEmpty())
<section class="pp-section pp-section--dark pp-specialists">
    <div class="pp-wrap">
        <div class="pp-head reveal">
            <div>
                <h2 class="pp-title pp-title--light pp-title--small">{{ $specialistsHeading }}</h2>
                @if($specialistsIntro)
                    <p class="pp-lead pp-lead--light">{{ $specialistsIntro }}</p>
                @endif
            </div>
            <a href="{{ route('specialist.index') }}" class="pp-link pp-link--light pp-link--small">All specialist journeys</a>
        </div>
        <div class="pp-specialists__mosaic reveal-stagger">
            @foreach($specialists->take(5) as $specialist)
                <a href="{{ route('specialist.show', $specialist) }}" class="pp-spanel">
                    <div class="pp-spanel__media" aria-hidden="true">
                        @if($specialist->coverUrl())
                            <img src="{{ $specialist->coverThumbUrl() ?: $specialist->coverUrl() }}" alt="{{ $specialist->name }} — specialist journeys" loading="lazy" decoding="async">
                        @endif
                    </div>
                    <div class="pp-spanel__veil" aria-hidden="true"></div>
                    <div class="pp-spanel__copy">
                        <h3>{{ $specialist->subtitle ?: $specialist->name }}</h3>
                        @if($specialist->teaser)
                            <p>{{ $specialist->teaser }}</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 10. Our people --}}
@if($team->isNotEmpty())
<section class="pp-section pp-people">
    <div class="pp-wrap">
        <div class="pp-head reveal">
            <div>
                <h2 class="pp-title pp-title--small">Meet the people who will look after you</h2>
            </div>
            <a href="{{ route('our-people') }}" class="pp-link pp-link--small">Meet our team</a>
        </div>
        <div class="pp-cards reveal-stagger">
            @foreach($team as $member)
                <article class="pp-card">
                    <div class="pp-card__media pp-card__media--portrait">
                        @if($member->coverUrl())
                            <img src="{{ $member->coverUrl() }}" alt="{{ $member->name }}" loading="lazy" decoding="async">
                        @endif
                    </div>
                    <div class="pp-card__body">
                        @if($member->role)
                            <p class="pp-eyebrow">{{ $member->role }}</p>
                        @endif
                        <h3>{{ $member->name }}</h3>
                        @if($member->bio)
                            <p>{{ $member->bio }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 11. Conservation --}}
<section class="pp-band">
    @if($reasonImage)
        <div class="pp-band__media" aria-hidden="true">
            <img src="{{ $reasonImage }}" alt="Conservation and community work supported by Pearl Pulse Safaris" loading="lazy" decoding="async">
        </div>
    @endif
    <div class="pp-band__veil" aria-hidden="true"></div>
    <div class="pp-band__copy reveal">
        <h2 class="pp-title pp-title--light">Travel with a reason</h2>
        <p class="pp-lead pp-lead--light">Permits fund protection. Local guides and camps create employment. Low-impact routing keeps wild places wild. Every journey can leave more than footprints.</p>
        <a href="{{ route('travel-with-a-reason') }}" class="pp-btn pp-btn--light">See how we give back</a>
    </div>
</section>

{{-- 12. True Pulse --}}
<section class="pp-section pp-pulse">
    <div class="pp-wrap">
        <div class="pp-head reveal">
            <div>
                <h2 class="pp-title pp-title--small">Live from the field</h2>
            </div>
            <a href="{{ route('true-pulse') }}" class="pp-btn pp-btn--dark pp-btn--small">Explore True Pulse</a>
        </div>
        <div class="reveal">
            <livewire:true-pulse-viewer :limit="0" :compact="true" />
        </div>
    </div>
</section>

{{-- 13. Selected stays --}}
@if($stayCountries->isNotEmpty())
<section class="pp-section pp-stays">
    <div class="pp-wrap">
        <div class="pp-stays__intro reveal">
            <div class="pp-center">
                <h2 class="pp-title pp-title--small">Places we have selected</h2>
                <p class="pp-lead">Lodges and camps chosen by country for location, character, and how they sit in the day. We do not own these stays.</p>
                <a href="{{ route('stays.index') }}" class="pp-btn pp-btn--dark pp-btn--small">All preferred lodges</a>
            </div>
        </div>
        <div class="pp-stays__grid reveal-stagger">
            @foreach($stayCountries as $item)
                <a href="{{ $item['href'] }}" class="pp-stay-card">
                    <div class="pp-stay-card__media">
                        @if($item['image'])
                            <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
                        @endif
                    </div>
                    <div class="pp-stay-card__shade" aria-hidden="true"></div>
                    <div class="pp-stay-card__body">
                        <p class="pp-stay-card__label">Preferred lodges</p>
                        <h3>{{ $item['name'] }}</h3>
                        @if(!empty($item['teaser']))
                            <p>{{ $item['teaser'] }}</p>
                        @endif
                        <span class="pp-btn pp-btn--light pp-btn--small">Explore</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 14. Quick FAQs --}}
@if($faqs->isNotEmpty())
<section class="pp-section pp-faqs">
    <div class="pp-wrap pp-wrap--narrow">
        <div class="pp-center reveal">
            <h2 class="pp-title pp-title--small">Questions guests ask first</h2>
        </div>
        <div class="pp-faq" x-data="{ open: 0 }">
            @foreach($faqs as $i => $faq)
                <div class="pp-faq__item">
                    <button
                        type="button"
                        class="pp-faq__trigger"
                        @click="open = open === {{ $i }} ? null : {{ $i }}"
                        :aria-expanded="(open === {{ $i }}).toString()"
                    >
                        <span>{{ $faq->question }}</span>
                        <span aria-hidden="true" x-text="open === {{ $i }} ? '−' : '+'"></span>
                    </button>
                    <div class="pp-faq__panel" x-show="open === {{ $i }}" x-cloak>
                        <p>{{ $faq->answer }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="pp-center pp-faqs__cta reveal">
            <a href="{{ route('faqs.index') }}" class="pp-btn pp-btn--dark">View all FAQs</a>
        </div>
    </div>
</section>
@endif

{{-- 15. Closing CTA --}}
<x-page-cta
    :heading="$homeCtaHeading"
    :text="$homeCtaText"
    button="Journey Finder"
    :href="route('journeys.finder')"
>
    <a href="{{ route('contact') }}" class="btn-outline">Talk to a specialist</a>
</x-page-cta>
@endsection
