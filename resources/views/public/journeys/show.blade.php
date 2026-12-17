@extends('layouts.public')

@section('title', $journey->seoTitle())
@section('meta_description', \Illuminate\Support\Str::limit($journey->seoDescription(), 160))
@section('og_image', $journey->coverUrl() ?: '')
@section('og_type', 'website')

@section('content')
<x-schema-breadcrumbs :items="[['label' => 'Journeys', 'href' => route('journeys.index')], ['label' => $journey->name]]" />
@php
    $cover = $journey->coverUrl();
    $video = $journey->videoPlaybackUrl();
    $itinerary = $journey->itineraryDays();
    $dayCount = count($itinerary);
    $countriesLabel = $journey->countries->pluck('name')->join(', ');
    $primaryCountry = $journey->countries->first();
    $hasHighlights = ! empty($journey->highlights);
    $galleryImages = $journey->images;
    $numberWords = [1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen'];
    $word = fn (int $n) => $numberWords[$n] ?? (string) $n;

    $routeStops = $journey->routeStops();
    $mapStops = array_values(array_filter($routeStops, fn ($s) => $s['lat'] !== null && $s['lng'] !== null));
    $hasRouteMap = $mapStops !== [];
    $hasEmbedMap = ! $hasRouteMap && (bool) $journey->map_embed_url;
    $hasMap = $hasRouteMap || $hasEmbedMap;
    $stopCount = count($routeStops);
    $placeCount = collect($routeStops)->pluck('name')->unique()->count();

    $tierKeys = $journey->tierKeys();
    $journeyStays = $journey->stays->isNotEmpty() ? $journey->stays : $itineraryStays->values();
    $stayCards = $journeyStays->map(function ($stay) use ($journey) {
        $nights = $stay->pivot->nights ?? null;

        return [
            'name' => $stay->name,
            'location' => $stay->location ?: ($stay->subtitle ?: null),
            'nights' => $nights,
            'tier' => $stay->pivot->tier ?? 'both',
            'image' => $stay->coverThumbUrl() ?: $stay->coverUrl(),
            'href' => route('stays.show', $stay),
        ];
    })->values();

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

    $galleryItems = $photoUrls->map(fn ($url) => ['type' => 'photo', 'url' => $url, 'embed' => null, 'poster' => $url, 'label' => null])->all();
    foreach ($itinerary as $dayRow) {
        $dayVideoUrl = $journey->dayVideoUrl($dayRow);
        if (! $dayVideoUrl) {
            continue;
        }
        $dayEmbed = \App\Support\VideoUrl::youtubePlayerEmbedUrl($dayVideoUrl);
        $dayPosterUrls = $journey->dayImageUrls($dayRow);
        $galleryItems[] = [
            'type' => 'video',
            'url' => $dayVideoUrl,
            'embed' => $dayEmbed,
            'poster' => $dayPosterUrls[0] ?? $cover,
            'label' => $dayRow['title'] ?? 'Video',
        ];
    }
    // Interleave a video early in the grid so the masonry has rhythm.
    $videos = array_values(array_filter($galleryItems, fn ($g) => $g['type'] === 'video'));
    $photos = array_values(array_filter($galleryItems, fn ($g) => $g['type'] === 'photo'));
    $galleryItems = $photos;
    foreach ($videos as $vi => $videoItem) {
        array_splice($galleryItems, min(3 + $vi * 3, count($galleryItems)), 0, [$videoItem]);
    }
    $galleryCount = count($galleryItems);
    $hasGallery = $galleryCount > 0;

    $paceLabel = $journey->pace ? strtolower($journey->pace) : 'unhurried';
    $seasonChip = $journey->seasonLabel();
@endphp

{{-- Hero --}}
<section class="pp-dhero">
    @if($cover || $video)
        <div class="pp-dhero__media" aria-hidden="true">
            <x-hero-media :video="$video" :image="$cover" :alt="$journey->name" />
        </div>
    @endif
    <div class="pp-dhero__inner">
        <p class="pp-crumb">
            <a href="{{ route('journeys.index') }}">Journeys</a>
            @if($primaryCountry)
                / <a href="{{ route('journeys.index', ['country' => $primaryCountry->slug]) }}">{{ $primaryCountry->name }}</a>
            @endif
        </p>
        <h1 class="pp-dhero__title">{{ $journey->name }}</h1>
        @if($journey->teaser || $journey->subtitle)
            <p class="pp-dhero__lead">{{ $journey->teaser ?: $journey->subtitle }}</p>
        @endif
        <div class="pp-chips">
            @if($journey->days || $journey->duration_label)
                <span>{{ $journey->days ? $journey->days.' days' : $journey->duration_label }}</span>
            @endif
            @if($countriesLabel)
                <span>{{ $countriesLabel }}</span>
            @endif
            @if($seasonChip)
                <span>{{ $seasonChip }}</span>
            @endif
            @if($journey->pace)
                <span>{{ $journey->pace }} pace</span>
            @endif
            @if($journey->vehicle)
                <span>{{ $journey->vehicle }}</span>
            @endif
        </div>
    </div>
</section>

@php
    $jumpItems = array_values(array_filter([
        ['id' => 'overview', 'label' => 'Overview'],
        $hasMap ? ['id' => 'map', 'label' => 'Map'] : null,
        $dayCount ? ['id' => 'days', 'label' => 'Day by day'] : null,
        $hasGallery ? ['id' => 'gallery', 'label' => 'Gallery'] : null,
        $stayCards->isNotEmpty() ? ['id' => 'stays', 'label' => 'Stays'] : null,
        ['id' => 'included', 'label' => 'Included'],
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

<nav class="pp-tabs" aria-label="On this page" x-data="journeyJumpNav()" x-effect="$data.active; $nextTick(() => { const a = $el.querySelector('.pp-tabs__link.is-active'); const box = $el.querySelector('.pp-tabs__links'); if (a && box) box.scrollTo({ left: a.offsetLeft - 24, behavior: 'smooth' }) })">
    <div class="pp-tabs__inner">
        <div class="pp-tabs__links" role="list">
            @foreach($jumpItems as $item)
                <a
                    href="#{{ $item['id'] }}"
                    class="pp-tabs__link"
                    role="listitem"
                    :class="{ 'is-active': active === '{{ $item['id'] }}' }"
                    @click="scrollTo($event, '{{ $item['id'] }}')"
                    :aria-current="active === '{{ $item['id'] }}' ? 'true' : 'false'"
                >{{ $item['label'] }}</a>
            @endforeach
        </div>
        <a href="#plan" class="pp-btn pp-btn--solid pp-btn--small pp-tabs__cta">Plan this journey</a>
    </div>
</nav>

{{-- Overview --}}
<section id="overview" class="pp-section pp-anchor">
    <div class="pp-wrap pp-doverview">
        <div class="reveal">
            <p class="pp-eyebrow">Overview</p>
            @if($journey->teaser)
                <h2 class="pp-title">{{ $journey->teaser }}</h2>
            @endif
            @if($journey->overview)
                <div class="prose-safari">{!! $journey->overview !!}</div>
            @endif
            <dl class="pp-facts">
                @if($journey->best_time)
                    <div><dt>Best time</dt><dd>{{ $journey->best_time }}</dd></div>
                @endif
                <div><dt>Investment</dt><dd>{{ $journey->priceLabel() }}</dd></div>
            </dl>
            <div class="pp-facts__actions">
                <livewire:favorite-button :journey="$journey" />
            </div>
        </div>
        @if($hasHighlights)
            <aside class="reveal">
                <p class="pp-eyebrow">Highlights</p>
                <ul class="pp-highlights">
                    @foreach($journey->highlights as $item)
                        <li>
                            @if(!empty($item['label']))
                                <span class="pp-highlights__label">{{ $item['label'] }}</span>
                            @endif
                            {{ $item['value'] ?? '' }}
                        </li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>
</section>

{{-- Route map --}}
@if($hasMap)
<section id="map" class="pp-routemap pp-anchor" data-route-map-root>
    <div class="pp-wrap">
        <p class="pp-eyebrow pp-eyebrow--light">Route map</p>
        <h2 class="pp-title pp-title--light pp-title--small">
            {{ $word((int) ($journey->days ?: $dayCount)) }} days, {{ $placeCount > 0 ? strtolower($word($placeCount)) : 'a few' }} {{ $placeCount === 1 ? 'place' : 'places' }}
        </h2>
        <div class="pp-routemap__stage">
            @if($hasRouteMap)
                <div class="pp-routemap__canvas" data-route-map data-stops="{{ json_encode($mapStops) }}"></div>
                <div class="pp-routemap__controls">
                    <button type="button" class="is-active" data-map-layer="street">Map</button>
                    <button type="button" data-map-layer="satellite">Satellite</button>
                    <button type="button" data-map-zoom="in" aria-label="Zoom in">+</button>
                    <button type="button" data-map-zoom="out" aria-label="Zoom out">&minus;</button>
                </div>
            @else
                <div class="pp-routemap__canvas">
                    <iframe src="{{ $journey->map_embed_url }}" loading="lazy" title="Journey map"></iframe>
                </div>
            @endif
            @if($routeStops !== [])
                <div class="pp-routemap__card">
                    <h3>Stops</h3>
                    <ol class="pp-routemap__stops">
                        @foreach($routeStops as $i => $stop)
                            <li>
                                <span>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }} {{ $stop['name'] }}</span>
                                @if($stop['nights'])
                                    <span>{{ $stop['nights'] }} {{ $stop['nights'] === 1 ? 'night' : 'nights' }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
    </div>
</section>
@endif

{{-- Day by day --}}
@if($dayCount)
<section id="days" class="pp-section pp-anchor" x-data="{ open: [0], current: 0, toggle(i) { this.open.includes(i) ? this.open = this.open.filter(n => n !== i) : this.open.push(i); this.current = i }, expandAll() { this.open = this.open.length === {{ $dayCount }} ? [] : [{{ implode(',', range(0, $dayCount - 1)) }}] }, jump(i) { if (!this.open.includes(i)) this.open.push(i); this.current = i; $nextTick(() => document.getElementById('day-' + i)?.scrollIntoView({ behavior: 'smooth', block: 'start' })) } }">
    <div class="pp-wrap pp-days__grid">
        <div class="pp-days__nav reveal">
            <p class="pp-eyebrow">Day by day</p>
            <h2 class="pp-title pp-title--small">{{ $word($dayCount) }} {{ $paceLabel }} days</h2>
            <ol>
                @foreach($itinerary as $i => $day)
                    <li>
                        <a href="#day-{{ $i }}" :class="{ 'is-active': current === {{ $i }} }" @click.prevent="jump({{ $i }})">
                            {{ str_pad((string) ($day['day'] ?? $loop->iteration), 2, '0', STR_PAD_LEFT) }} {{ $day['title'] ?? '' }}
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="pp-days__list">
            <div class="pp-days__top">
                <span class="pp-eyebrow" style="margin:0">The itinerary</span>
                <button type="button" @click="expandAll()" x-text="open.length === {{ $dayCount }} ? 'Collapse all' : 'Expand all'">Expand all</button>
            </div>
            @foreach($itinerary as $i => $day)
                @php
                    $stay = ! empty($day['stay_id']) ? ($itineraryStays[(int) $day['stay_id']] ?? null) : null;
                    $stayLabel = $journey->dayStayLabel($day, $stay);
                    $meals = $journey->dayMeals($day);
                    $mealLabels = count($meals) === 3
                        ? ['All meals']
                        : array_map(fn ($code) => ['B' => 'Breakfast', 'L' => 'Lunch', 'D' => 'Dinner'][$code] ?? $code, $meals);
                    $dayImageUrls = $journey->dayImageUrls($day);
                    if ($dayImageUrls === [] && $stay?->coverUrl()) {
                        $dayImageUrls = [$stay->coverUrl()];
                    }
                    $heroImage = $dayImageUrls[0] ?? null;
                    $sideImages = array_slice($dayImageUrls, 1, 3);
                    $dayVideo = $journey->dayVideoUrl($day);
                    $dayYoutube = \App\Support\VideoUrl::youtubePlayerEmbedUrl($dayVideo);
                    $dayNumber = str_pad((string) ($day['day'] ?? $loop->iteration), 2, '0', STR_PAD_LEFT);
                    $metaBits = array_filter([
                        $stayLabel ? 'Overnight · '.$stayLabel : null,
                        $mealLabels !== [] ? implode(' · ', $mealLabels) : null,
                    ]);
                @endphp
                <article class="pp-day" id="day-{{ $i }}">
                    <button type="button" class="pp-day__head" @click="toggle({{ $i }})" :aria-expanded="open.includes({{ $i }}).toString()">
                        <span class="pp-day__num">{{ $dayNumber }}</span>
                        <span class="pp-day__title">{{ $day['title'] ?? '' }}</span>
                        <span class="pp-day__toggle" x-text="open.includes({{ $i }}) ? 'Close −' : 'Open +'">Open +</span>
                    </button>
                    <div class="pp-day__body" x-show="open.includes({{ $i }})" x-collapse @if($i !== 0) x-cloak @endif>
                        @if($metaBits !== [])
                            <p class="pp-day__meta">{{ implode(' · ', $metaBits) }}</p>
                        @endif
                        @if(! empty($day['description']))
                            <p class="pp-day__text">{{ $day['description'] }}</p>
                        @endif
                        @if($dayYoutube || $dayVideo || $heroImage)
                            <div class="pp-day__stage">
                                @if($dayYoutube)
                                    <iframe src="{{ $dayYoutube }}" title="{{ $day['title'] ?? $journey->name }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen loading="lazy"></iframe>
                                @elseif($dayVideo)
                                    <video controls playsinline preload="metadata" @if($heroImage) poster="{{ $heroImage }}" @endif>
                                        <source src="{{ $dayVideo }}" type="video/mp4">
                                    </video>
                                @else
                                    <img src="{{ $heroImage }}" alt="{{ $day['title'] ?? $journey->name }}" loading="lazy" decoding="async">
                                @endif
                            </div>
                            @if($sideImages !== [])
                                <div class="pp-day__thumbs">
                                    @foreach($sideImages as $imageUrl)
                                        <div class="pp-day__thumb"><img src="{{ $imageUrl }}" alt="{{ $journey->name }} — day photo" loading="lazy" decoding="async"></div>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Gallery --}}
@if($hasGallery)
<section
    id="gallery"
    class="pp-section pp-anchor"
    x-data="{
        filter: 'all', all: false, li: null, items: @js($galleryItems),
        get lightbox() { return this.li === null ? null : this.items[this.li] },
        matches(i) { const item = this.items[i]; return this.filter === 'all' || (this.filter === 'photos' && item.type === 'photo') || (this.filter === 'videos' && item.type === 'video') },
        visible(i) { return this.matches(i) && (this.all || i < 7) },
        step(d) { const n = this.items.length; let k = this.li; for (let t = 0; t < n; t++) { k = (k + d + n) % n; if (this.matches(k)) { this.li = k; return } } }
    }"
    @keydown.escape.window="li = null" @keydown.arrow-right.window="li !== null && step(1)" @keydown.arrow-left.window="li !== null && step(-1)"
>
    <div class="pp-wrap">
        <div class="pp-head reveal">
            <div>
                <p class="pp-eyebrow">Gallery</p>
                <h2 class="pp-title pp-title--small">The journey in pictures</h2>
            </div>
            <div class="pp-gallery__filters">
                <button type="button" class="pp-toggle" :class="{ 'is-active': filter === 'all' }" @click="filter = 'all'">All</button>
                <button type="button" class="pp-toggle" :class="{ 'is-active': filter === 'photos' }" @click="filter = 'photos'">Photos</button>
                @if(count($videos))
                    <button type="button" class="pp-toggle" :class="{ 'is-active': filter === 'videos' }" @click="filter = 'videos'">Videos</button>
                @endif
            </div>
        </div>

        <div class="pp-gallery__grid">
            @foreach($galleryItems as $gi => $item)
                <figure class="pp-gallery__item {{ $gi === 0 ? 'pp-gallery__item--big' : '' }}" x-show="visible({{ $gi }})" @if($gi >= 7) x-cloak @endif>
                    <button type="button" class="pp-gallery__btn" @click="li = {{ $gi }}" aria-label="Open {{ $item['type'] }}">
                        <img src="{{ $item['poster'] ?: $item['url'] }}" alt="{{ $item['label'] ?? $journey->name }}" loading="lazy" decoding="async">
                        @if($item['type'] === 'video')
                            <span class="pp-gallery__badge">Video</span>
                        @endif
                    </button>
                </figure>
            @endforeach
        </div>

        @if($galleryCount > 7)
            <div class="pp-gallery__more">
                <button type="button" class="pp-btn pp-btn--dark" @click="all = !all" x-text="all ? 'Show fewer' : 'View all {{ $galleryCount }}'">View all {{ $galleryCount }}</button>
            </div>
        @endif
    </div>

    <div class="pp-lightbox" x-show="lightbox" x-cloak @click.self="li = null">
        <button type="button" class="pp-lightbox__close" @click="li = null" aria-label="Close">&times;</button>
        <button type="button" class="pp-lightbox__nav pp-lightbox__nav--prev" @click="step(-1)" aria-label="Previous">&lsaquo;</button>
        <button type="button" class="pp-lightbox__nav pp-lightbox__nav--next" @click="step(1)" aria-label="Next">&rsaquo;</button>
        <template x-if="lightbox && lightbox.type === 'photo'">
            <img :src="lightbox.url" alt="{{ $journey->name }} photo gallery image">
        </template>
        <template x-if="lightbox && lightbox.type === 'video' && lightbox.embed">
            <iframe :src="lightbox.embed" class="pp-lightbox__frame" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
        </template>
        <template x-if="lightbox && lightbox.type === 'video' && !lightbox.embed">
            <video :src="lightbox.url" controls autoplay playsinline></video>
        </template>
    </div>
</section>
@endif

{{-- Stays --}}
@if($stayCards->isNotEmpty())
<section id="stays" class="pp-section pp-anchor" x-data="{ tier: '{{ $tierKeys[0] }}' }">
    <div class="pp-wrap">
        <div class="pp-head reveal">
            <div>
                <p class="pp-eyebrow">Selected stays</p>
                <h2 class="pp-title pp-title--small">Where you will sleep</h2>
            </div>
            @if(count($tierKeys) > 1)
                <div class="pp-stays-switch" role="group" aria-label="Stay tier">
                    @foreach($tierKeys as $tierKey)
                        <button type="button" :class="{ 'is-active': tier === '{{ $tierKey }}' }" @click="tier = '{{ $tierKey }}'">{{ ucfirst($tierKey) }}</button>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="pp-stays-grid reveal-stagger">
            @foreach($stayCards as $card)
                <a href="{{ $card['href'] }}" class="pp-stay" x-show="'{{ $card['tier'] }}' === 'both' || '{{ $card['tier'] }}' === tier" @if(! in_array($card['tier'], ['both', $tierKeys[0]], true)) x-cloak @endif>
                    <div class="pp-stay__media">
                        @if($card['image'])
                            <img src="{{ $card['image'] }}" alt="{{ $card['name'] }}" loading="lazy" decoding="async">
                        @endif
                    </div>
                    <div class="pp-stay__body">
                        <h3>{{ $card['name'] }}</h3>
                        <p>
                            @if($card['nights']){{ $card['nights'] }} {{ $card['nights'] === 1 ? 'night' : 'nights' }}@endif
                            @if($card['nights'] && $card['location']) · @endif
                            {{ $card['location'] }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Included --}}
<section id="included" class="pp-section pp-anchor">
    <div class="pp-wrap pp-included reveal">
        <div>
            <h3>Included</h3>
            <ul>
                @foreach($journey->included ?? [] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
        <div>
            <h3>Not included</h3>
            <ul>
                @foreach($journey->not_included ?? [] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

{{-- Proposal --}}
@php
    $proposalWhatsapp = app(\App\Services\SettingService::class)->whatsappUrl('Hello Pearl Pulse — I would like a private proposal for '.$journey->name.'.');
@endphp
<section id="plan" class="pp-proposal pp-anchor">
    <div class="pp-wrap pp-proposal__grid">
        <div class="reveal">
            <p class="pp-eyebrow pp-eyebrow--light">Make it yours</p>
            <h2 class="pp-title pp-title--light">Private proposal, rewritten around you.</h2>
            <p class="pp-lead pp-lead--light">We reply within one working day with dates, stays and an honest view on seasons.</p>
            @if($proposalWhatsapp)
                <p style="margin-top:2rem"><a href="{{ $proposalWhatsapp }}" target="_blank" rel="noopener" class="pp-btn pp-btn--light pp-btn--ghost">WhatsApp us</a></p>
            @endif
        </div>
        <div class="pp-proposal__form reveal">
            <livewire:enquiry-form variant="proposal" :journey-slug="$journey->slug" />
        </div>
    </div>
</section>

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
            <a href="#plan" class="btn-primary text-xs whitespace-nowrap">Plan this journey</a>
        </div>
    </div>
</div>

@push('head')
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'TouristTrip',
    'name' => $journey->name,
    'url' => url()->current(),
    'description' => \Illuminate\Support\Str::limit(strip_tags($journey->seoDescription()), 300),
    'image' => $cover ? (\Illuminate\Support\Str::startsWith($cover, ['http://', 'https://']) ? $cover : url($cover)) : null,
    'touristType' => 'Safari',
    'inLanguage' => 'en',
    'provider' => ['@type' => 'TravelAgency', 'name' => config('app.name'), 'url' => url('/')],
    'itinerary' => array_map(fn ($d) => ['@type' => 'TouristDestination', 'name' => $d['title'] ?? ''], $itinerary),
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endpush
@endsection
