@extends('layouts.public')

@section('title', $journey->seoTitle())
@section('meta_description', \Illuminate\Support\Str::limit($journey->seoDescription(), 160))

@section('content')
@php
    $cover = $journey->coverUrl();
    $video = $journey->videoPlaybackUrl();
    $itinerary = $journey->itineraryDays();
    $dayCount = count($itinerary);
    $countriesLabel = $journey->countries->pluck('name')->join(', ');
    $hasMap = (bool) $journey->map_embed_url;
    $hasHighlights = ! empty($journey->highlights);
    $galleryImages = $journey->images;
    $dayImages = collect($itinerary)->flatMap(function ($day) use ($journey, $itineraryStays) {
        $urls = $journey->dayImageUrls($day);
        if ($urls === []) {
            $stay = ! empty($day['stay_id']) ? ($itineraryStays[(int) $day['stay_id']] ?? null) : null;
            if ($stay?->coverUrl()) {
                $urls = [$stay->coverUrl()];
            }
        }

        return $urls;
    })->filter()->values();
    $photoUrls = collect($galleryImages->map(fn ($image) => $image->url())->all())
        ->merge($dayImages)
        ->filter()
        ->unique()
        ->values();
@endphp

<section class="journey-hero relative min-h-[58svh] md:min-h-[70svh] lg:min-h-[78svh] flex items-end overflow-hidden bg-forest">
    <x-hero-media :video="$video" :image="$cover" :alt="$journey->name" />
    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/35 to-transparent"></div>
    <div class="relative z-10 mx-auto w-full max-w-7xl px-4 pb-10 pt-10 sm:px-5 sm:pb-14 lg:px-8 lg:pb-16">
        <p class="text-[11px] sm:text-[13px] tracking-[0.2em] uppercase text-sand/70 fade-up">Sample itinerary</p>
        <h1 class="journey-hero__title font-display text-sand mt-2 sm:mt-3 fade-up">{{ $journey->name }}</h1>
        @if($journey->subtitle)
            <p class="mt-3 text-base sm:text-lg md:text-xl text-sand/80 font-light max-w-2xl fade-up" style="animation-delay: 0.08s">{{ $journey->subtitle }}</p>
        @endif
        <div class="journey-hero-meta mt-5 sm:mt-8 fade-up" style="animation-delay: 0.14s">
            @if($journey->duration_label)
                <span>{{ $journey->duration_label }}</span>
            @endif
            @if($countriesLabel)
                <span>{{ $countriesLabel }}</span>
            @endif
            <span>{{ $journey->priceLabel() }}</span>
        </div>
    </div>
</section>

@php
    $jumpItems = array_values(array_filter([
        ['id' => 'overview', 'label' => 'Overview'],
        $hasHighlights ? ['id' => 'highlights', 'label' => 'Highlights'] : null,
        $dayCount ? ['id' => 'days', 'label' => 'Day by day'] : null,
        ['id' => 'included', 'label' => 'Included'],
        $hasMap ? ['id' => 'map', 'label' => 'Map'] : null,
        $photoUrls->isNotEmpty() ? ['id' => 'photos', 'label' => 'Photos'] : null,
    ]));
    $jumpSections = array_column($jumpItems, 'id');
@endphp

<script>
    window.journeyJumpNav = function journeyJumpNav() {
        return {
            active: 'overview',
            sections: @json($jumpSections),
            observer: null,
            init() {
                const ids = this.sections;
                const nodes = ids
                    .map((id) => document.getElementById(id))
                    .filter(Boolean);

                if (!nodes.length) {
                    return;
                }

                const measureOffset = () => {
                    const chrome = parseFloat(
                        getComputedStyle(document.documentElement)
                            .getPropertyValue('--site-chrome-height')
                    ) || 76;
                    const navHeight = this.$el.offsetHeight || 48;
                    return chrome + navHeight + 8;
                };

                const syncFromScroll = () => {
                    const offset = measureOffset();
                    let current = ids[0];
                    for (const id of ids) {
                        const el = document.getElementById(id);
                        if (!el) continue;
                        if (el.getBoundingClientRect().top - offset <= 1) {
                            current = id;
                        }
                    }
                    if (this.active !== current) {
                        this.active = current;
                    }
                };

                this.observer = new IntersectionObserver(
                    () => syncFromScroll(),
                    {
                        rootMargin: '-20% 0px -55% 0px',
                        threshold: [0, 0.1, 0.25, 0.5, 0.75],
                    }
                );

                nodes.forEach((node) => this.observer.observe(node));
                window.addEventListener('scroll', syncFromScroll, { passive: true });
                window.addEventListener('resize', syncFromScroll, { passive: true });
                syncFromScroll();

                this._onScroll = syncFromScroll;
            },
            scrollTo(event, id) {
                event.preventDefault();
                const el = document.getElementById(id);
                if (!el) return;
                this.active = id;
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                history.replaceState(null, '', '#' + id);
            },
            destroy() {
                this.observer?.disconnect();
                if (this._onScroll) {
                    window.removeEventListener('scroll', this._onScroll);
                    window.removeEventListener('resize', this._onScroll);
                }
            },
        };
    };
</script>

<nav
    class="journey-jump"
    aria-label="On this page"
    x-data="journeyJumpNav()"
>
    <div class="journey-jump__inner">
        <div class="journey-jump__links" role="list">
            @foreach($jumpItems as $item)
                <a
                    href="#{{ $item['id'] }}"
                    class="journey-jump__link"
                    role="listitem"
                    :class="{ 'is-active': active === '{{ $item['id'] }}' }"
                    @click="scrollTo($event, '{{ $item['id'] }}')"
                    :aria-current="active === '{{ $item['id'] }}' ? 'true' : 'false'"
                >
                    <span class="journey-jump__label">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
        <div class="journey-jump__aside" aria-hidden="true">
            <p class="journey-jump__aside-name">{{ $journey->name }}</p>
            <p class="journey-jump__aside-meta">{{ $journey->priceLabel() }}</p>
        </div>
    </div>
</nav>

<section id="overview" class="surface surface--beige py-10 sm:py-14 lg:py-24 scroll-mt-28">
    <div class="mx-auto max-w-7xl px-4 sm:px-5 lg:px-8 grid gap-8 sm:gap-10 lg:gap-14 lg:grid-cols-12">
        <div class="lg:col-span-7 reveal">
            @if($journey->teaser)
                <p class="font-display text-xl sm:text-2xl md:text-3xl text-charcoal leading-snug">{{ $journey->teaser }}</p>
            @endif
            <div class="prose-safari {{ $journey->teaser ? 'mt-8 sm:mt-10' : '' }}">{!! $journey->overview !!}</div>
        </div>
        <aside class="lg:col-span-5 lg:pl-4">
            <div class="journey-glance surface surface--white p-5 sm:p-7 lg:p-8">
                <div class="flex items-center justify-between gap-4 mb-5 sm:mb-6">
                    <h2 class="text-[13px] tracking-[0.2em] uppercase text-muted">At a glance</h2>
                    <livewire:favorite-button :journey="$journey" />
                </div>
                <dl class="space-y-4 sm:space-y-5">
                    @if($journey->duration_label)
                        <div>
                            <dt class="text-xs tracking-[0.15em] uppercase text-muted">Days</dt>
                            <dd class="mt-1 text-charcoal font-display text-2xl">{{ $journey->duration_label }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs tracking-[0.15em] uppercase text-muted">Investment</dt>
                        <dd class="mt-1 text-charcoal">{{ $journey->priceLabel() }}</dd>
                    </div>
                    @if($journey->best_time)
                        <div>
                            <dt class="text-xs tracking-[0.15em] uppercase text-muted">Best time</dt>
                            <dd class="mt-1 text-charcoal">{{ $journey->best_time }}</dd>
                        </div>
                    @endif
                    @if($countriesLabel)
                        <div>
                            <dt class="text-xs tracking-[0.15em] uppercase text-muted">Countries</dt>
                            <dd class="mt-1 text-charcoal">{{ $countriesLabel }}</dd>
                        </div>
                    @endif
                </dl>
                <a href="{{ route('plan', ['journey' => $journey->slug]) }}" class="btn-primary mt-6 sm:mt-8 w-full text-center">Customize this journey</a>
            </div>
        </aside>
    </div>
</section>

@if($hasHighlights)
<section id="highlights" class="surface surface--beige py-10 sm:py-14 lg:py-20 scroll-mt-28">
    <div class="mx-auto max-w-7xl px-4 sm:px-5 lg:px-8">
        <h2 class="font-display text-3xl sm:text-4xl md:text-5xl text-charcoal mb-6 sm:mb-10 reveal">Highlights</h2>
        <ul class="journey-highlights reveal">
            @foreach($journey->highlights as $item)
                <li class="journey-highlight">
                    <span class="journey-highlight__label">{{ $item['label'] ?? 'Highlight' }}</span>
                    <span class="journey-highlight__value">{{ $item['value'] ?? '' }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

@if($dayCount)
<section id="days" class="day-chapter surface surface--beige py-14 sm:py-20 lg:py-28 scroll-mt-28">
    <div class="mx-auto max-w-7xl px-4 sm:px-5 lg:px-8">
        <header class="day-chapter__header reveal">
            <p class="day-chapter__kicker">The itinerary</p>
            <h2 class="day-chapter__heading font-display">Day by day</h2>
        </header>

        <ol class="day-chapter__list">
            @foreach($itinerary as $i => $day)
                @php
                    $stay = ! empty($day['stay_id']) ? ($itineraryStays[(int) $day['stay_id']] ?? null) : null;
                    $stayLabel = $journey->dayStayLabel($day, $stay);
                    $meals = $journey->dayMeals($day);
                    $mealLabels = array_map(
                        fn ($code) => ['B' => 'Breakfast', 'L' => 'Lunch', 'D' => 'Dinner'][$code] ?? $code,
                        $meals
                    );
                    $dayImageUrls = $journey->dayImageUrls($day);
                    if ($dayImageUrls === [] && $stay?->coverUrl()) {
                        $dayImageUrls = [$stay->coverUrl()];
                    }
                    $heroImage = $dayImageUrls[0] ?? null;
                    $sideImages = array_slice($dayImageUrls, 1);
                    $dayPoster = $heroImage;
                    $dayVideo = $journey->dayVideoUrl($day);
                    $dayYoutube = \App\Support\VideoUrl::youtubePlayerEmbedUrl($dayVideo);
                    $dayNumber = str_pad((string) ($day['day'] ?? $loop->iteration), 2, '0', STR_PAD_LEFT);
                @endphp
                <li class="day-chapter__day reveal {{ $i % 2 === 1 ? 'day-chapter__day--flip' : '' }}">
                    <div class="day-chapter__index" aria-hidden="true">
                        <span class="day-chapter__num font-display">{{ $dayNumber }}</span>
                    </div>

                    <div class="day-chapter__body">
                        @if($dayYoutube || $dayVideo || $dayImageUrls !== [])
                            <div class="day-chapter__visual">
                                <div class="day-chapter__stage">
                                    @if($dayYoutube || $dayVideo)
                                        <figure class="day-chapter__frame day-chapter__frame--video">
                                            @if($dayYoutube)
                                                <iframe
                                                    src="{{ $dayYoutube }}"
                                                    title="{{ $day['title'] ?? $journey->name }}"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                    referrerpolicy="strict-origin-when-cross-origin"
                                                    allowfullscreen
                                                    loading="lazy"
                                                ></iframe>
                                            @else
                                                <video
                                                    controls
                                                    playsinline
                                                    preload="metadata"
                                                    @if($dayPoster) poster="{{ $dayPoster }}" @endif
                                                >
                                                    <source src="{{ $dayVideo }}" type="video/mp4">
                                                </video>
                                            @endif
                                        </figure>
                                    @elseif($heroImage)
                                        <figure class="day-chapter__frame day-chapter__frame--hero">
                                            <img
                                                src="{{ $heroImage }}"
                                                alt="{{ $day['title'] ?? $journey->name }}"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        </figure>
                                    @endif

                                    @if($sideImages !== [])
                                        <div class="day-chapter__thumbs">
                                            @foreach($sideImages as $imageUrl)
                                                <figure class="day-chapter__frame day-chapter__frame--thumb">
                                                    <img
                                                        src="{{ $imageUrl }}"
                                                        alt="{{ $day['title'] ?? $journey->name }}"
                                                        loading="lazy"
                                                        decoding="async"
                                                    >
                                                </figure>
                                            @endforeach
                                        </div>
                                    @elseif($heroImage && ($dayYoutube || $dayVideo))
                                        <div class="day-chapter__thumbs day-chapter__thumbs--solo">
                                            <figure class="day-chapter__frame day-chapter__frame--thumb">
                                                <img
                                                    src="{{ $heroImage }}"
                                                    alt="{{ $day['title'] ?? $journey->name }}"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            </figure>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="day-chapter__copy">
                            <p class="day-chapter__label">Day {{ $day['day'] ?? $loop->iteration }}</p>
                            <h3 class="day-chapter__title font-display">{{ $day['title'] ?? '' }}</h3>
                            @if(! empty($day['description']))
                                <p class="day-chapter__text">{{ $day['description'] }}</p>
                            @endif

                            @if($mealLabels !== [] || $stayLabel)
                                <dl class="day-chapter__meta">
                                    @if($mealLabels !== [])
                                        <div>
                                            <dt>Meals</dt>
                                            <dd>{{ implode(' · ', $mealLabels) }}</dd>
                                        </div>
                                    @endif
                                    @if($stayLabel)
                                        <div>
                                            <dt>Overnight</dt>
                                            <dd>{{ $stayLabel }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif

<section id="included" class="surface surface--beige py-10 sm:py-14 lg:py-20 scroll-mt-28">
    <div class="mx-auto max-w-7xl px-4 sm:px-5 lg:px-8 grid gap-10 sm:gap-12 md:grid-cols-2 reveal">
        <div>
            <h2 class="font-display text-2xl sm:text-3xl text-charcoal mb-4 sm:mb-5">What’s included</h2>
            <ul class="space-y-3 text-muted text-[0.95rem] sm:text-base">
                @foreach($journey->included ?? [] as $item)
                    <li class="flex gap-3"><span class="text-forest mt-1" aria-hidden="true">—</span><span>{{ $item }}</span></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2 class="font-display text-2xl sm:text-3xl text-charcoal mb-4 sm:mb-5">What’s not included</h2>
            <ul class="space-y-3 text-muted text-[0.95rem] sm:text-base">
                @foreach($journey->not_included ?? [] as $item)
                    <li class="flex gap-3"><span class="text-forest/40 mt-1" aria-hidden="true">—</span><span>{{ $item }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

@if($hasMap)
<section id="map" class="surface surface--beige pb-4 scroll-mt-28">
    <div class="mx-auto max-w-7xl px-4 sm:px-5 lg:px-8 mb-5 sm:mb-6">
        <h2 class="font-display text-3xl sm:text-4xl text-charcoal reveal">Map</h2>
    </div>
    <div class="aspect-[4/3] sm:aspect-[16/9] lg:aspect-[21/9] bg-forest/5">
        <iframe src="{{ $journey->map_embed_url }}" class="h-full w-full border-0" loading="lazy" title="Journey map"></iframe>
    </div>
</section>
@endif

@if($photoUrls->isNotEmpty())
<section id="photos" class="surface surface--beige py-10 sm:py-14 lg:py-24 scroll-mt-28">
    <div class="mx-auto max-w-7xl px-4 sm:px-5 lg:px-8">
        <h2 class="font-display text-3xl sm:text-4xl md:text-5xl text-charcoal mb-6 sm:mb-10 reveal">Photos</h2>
        <div class="journey-photos reveal-stagger">
            @foreach($photoUrls as $index => $url)
                <figure class="journey-photos__item {{ $index % 5 === 0 ? 'journey-photos__item--wide' : '' }}">
                    <img
                        src="{{ $url }}"
                        alt="{{ $journey->name }}"
                        loading="lazy"
                        decoding="async"
                    >
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

<x-page-cta
    heading="Make this journey yours"
    text="Customize this journey — we will reshape days, stays, and pace around you."
    button="Customize this journey"
    :href="route('plan', ['journey' => $journey->slug])"
/>

<div class="journey-sticky-bar" aria-label="Journey actions">
    <div class="journey-sticky-bar__inner">
        <div class="journey-sticky-bar__meta">
            <p class="font-display text-base sm:text-lg text-charcoal leading-tight truncate">{{ $journey->name }}</p>
            <p class="text-[10px] sm:text-xs tracking-[0.08em] uppercase text-muted mt-0.5">
                @if($journey->duration_label){{ $journey->duration_label }} · @endif{{ $journey->priceLabel() }}
            </p>
        </div>
        <div class="journey-sticky-bar__actions">
            <livewire:favorite-button :journey="$journey" :key="'fav-sticky-'.$journey->id" />
            <a href="{{ route('plan', ['journey' => $journey->slug]) }}" class="btn-primary text-xs whitespace-nowrap">Customize</a>
        </div>
    </div>
</div>

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'TouristTrip',
    'name' => $journey->name,
    'description' => $journey->seoDescription(),
    'touristType' => 'Safari',
    'itinerary' => array_map(fn ($d) => ['@type' => 'TouristDestination', 'name' => $d['title'] ?? ''], $itinerary),
], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
@endsection
