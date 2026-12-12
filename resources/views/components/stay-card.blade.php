@props(['stay', 'level' => 3])

@php
    $cover = $stay->coverThumbUrl() ?: $stay->coverUrl();
    $countryName = $stay->destination?->country?->name;
@endphp

<a href="{{ route('stays.show', $stay) }}" {{ $attributes->class(['destination-card destination-card--overlay group']) }}>
    <div class="overflow-hidden bg-forest/10">
        @if($cover)
            <img src="{{ $cover }}" alt="{{ $stay->name }}" loading="lazy" decoding="async">
        @else
            <div class="aspect-[4/5] bg-forest"></div>
        @endif
    </div>
    <div class="destination-card-meta">
        @if($countryName)
            <p class="text-[13px] tracking-[0.18em] uppercase text-white/70">{{ $countryName }}</p>
        @endif
        <h{{ $level }} class="font-display text-2xl md:text-3xl text-white mt-1">
            {{ $stay->name }}
        </h{{ $level }}>
        @if($stay->location)
            <p class="mt-1 text-sm text-white/75">{{ $stay->location }}</p>
        @endif
        <span class="destination-country-card__cta mt-4">Explore</span>
    </div>
</a>
