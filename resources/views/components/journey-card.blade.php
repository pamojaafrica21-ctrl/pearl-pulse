@props([
    'journey',
    'variant' => 'default',
    'level' => 3,
])

@php
    $cover = $journey->coverThumbUrl() ?: $journey->coverUrl();
    $countries = $journey->relationLoaded('countries')
        ? $journey->countries->pluck('name')->join(' · ')
        : '';
    $isSignature = $variant === 'signature';
    $kicker = $journey->duration_label
        ?: ($countries ? \Illuminate\Support\Str::before($countries, ' · ') : 'Safari');
@endphp

@if($variant === 'row')
    @php
        $rowCover = $journey->coverUrl() ?: $cover;
        $rowMeta = collect([
            $journey->days ? $journey->days.' days' : $journey->duration_label,
            $countries,
            'Private',
        ])->filter()->join(' · ');
        $rowRoute = $journey->routeLine();
        $rowCaption = $journey->destinations->first()?->name ?? $journey->countries->first()?->name;
    @endphp
    <a href="{{ route('journeys.show', $journey) }}" {{ $attributes->class(['pp-jrow group']) }}>
        <div class="pp-jrow__media">
            @if($rowCover)
                <img src="{{ $cover ?: $rowCover }}" alt="{{ $journey->name }}" loading="lazy" decoding="async">
            @endif
            @if($rowCaption)
                <span class="pp-jrow__caption">{{ $rowCaption }}</span>
            @endif
        </div>
        <div class="pp-jrow__body">
            <p class="pp-jrow__meta">{{ $rowMeta }}</p>
            <h{{ $level }} class="pp-jrow__title">{{ $journey->name }}</h{{ $level }}>
            @if($journey->teaser)
                <p class="pp-jrow__teaser">{{ $journey->teaser }}</p>
            @endif
            @if($rowRoute)
                <p class="pp-jrow__route">{{ $rowRoute }}</p>
            @endif
        </div>
        <div class="pp-jrow__aside">
            <span class="pp-jrow__tiers">{{ $journey->tiersLabel() }}</span>
            <span class="pp-jrow__price">Private proposal</span>
            <span class="pp-btn pp-btn--dark pp-btn--small pp-jrow__cta">View journey</span>
        </div>
    </a>
@elseif($isSignature)
    <a
        href="{{ route('journeys.show', $journey) }}"
        {{ $attributes->class(['journey-card journey-card--signature group']) }}
        data-card-scroller-item
    >
        @if($cover)
            <img src="{{ $cover }}" alt="{{ $journey->name }}" loading="lazy" decoding="async">
        @else
            <div class="journey-card__fallback" aria-hidden="true"></div>
        @endif
        <div class="journey-card__shade" aria-hidden="true"></div>
        <div class="journey-card__overlay">
            <p class="journey-card__country">{{ $kicker }}</p>
            <h{{ $level }} class="journey-card__title">{{ $journey->name }}</h{{ $level }}>
            @if($journey->teaser)
                <p class="journey-card__teaser">{{ $journey->teaser }}</p>
            @endif
            <span class="journey-card__cta">Explore journey</span>
        </div>
    </a>
@else
    <a href="{{ route('journeys.show', $journey) }}" {{ $attributes->class(['journey-card journey-card--listing group']) }}>
        <div class="journey-card__media">
            @if($cover)
                <img src="{{ $cover }}" alt="{{ $journey->name }}" loading="lazy" decoding="async">
            @else
                <div class="journey-card__fallback" aria-hidden="true"></div>
            @endif
            <div class="journey-card__shade" aria-hidden="true"></div>
        </div>
        <div class="journey-card__body">
            <p class="journey-card__meta">
                {{ $countries ?: 'East Africa' }}
                @if($journey->duration_label)
                    <span aria-hidden="true"> · </span>{{ $journey->duration_label }}
                @endif
            </p>
            <h{{ $level }} class="journey-card__title">{{ $journey->name }}</h{{ $level }}>
            @if($journey->teaser)
                <p class="journey-card__teaser">{{ $journey->teaser }}</p>
            @endif
            <div class="journey-card__footer">
                <span class="journey-card__price">{{ $journey->priceLabel() }}</span>
                <span class="journey-card__cta">Explore journey</span>
            </div>
        </div>
    </a>
@endif
