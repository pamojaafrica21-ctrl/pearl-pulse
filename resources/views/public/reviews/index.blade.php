@extends('layouts.public')

@section('title', 'Guest stories | Pearl Pulse Safaris')
@section('meta_description', 'Quotes and photographs from guests who travelled with Pearl Pulse across East Africa — plus links to Google and Tripadvisor reviews.')

@php
    $platformReviewList = $platformReviews['reviews'] ?? [];
    $hasPlatformSummary = ! empty($platformReviews['google']) || ! empty($platformReviews['tripadvisor']);
    $hasPlatformReviews = $platformReviewList !== [];
@endphp

@section('content')
<section class="surface surface--beige pt-16 pb-10 lg:pt-20">
    <div class="reveal mx-auto max-w-3xl px-5 lg:px-8 text-center">
        <p class="section-eyebrow">Guest stories</p>
        <h1 class="font-display text-4xl md:text-5xl text-charcoal">The journeys our guests remember</h1>
        <p class="mt-4 text-muted leading-relaxed">Words and photographs from private journeys — shared with permission. Read more on Google and Tripadvisor when you are ready.</p>
        <x-review-platform-links
            :links="$reviewLinks ?? []"
            :show-lead="false"
            class="mt-8"
        />
    </div>
</section>

<section class="surface surface--beige pb-20 lg:pb-28">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        @if($hasPlatformSummary)
            <div class="pp-voices__platforms justify-center reveal mb-10">
                @foreach(['google' => 'Google', 'tripadvisor' => 'Tripadvisor'] as $key => $label)
                    @if(! empty($platformReviews[$key]))
                        @php $platform = $platformReviews[$key]; @endphp
                        <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer" class="pp-voices__platform">
                            <x-platform-logo :platform="$label" :size="22" />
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
        @endif

        @if($hasPlatformReviews)
            <div class="guest-stories grid gap-8 md:grid-cols-2 lg:grid-cols-3 mb-14">
                @foreach($platformReviewList as $review)
                    <blockquote class="guest-stories__card reveal flex flex-col justify-between {{ !empty($review['photos']) ? 'guest-stories__card--photo' : '' }}">
                        <div>
                            @if(!empty($review['photos']))
                                <div class="mb-5 grid gap-2 {{ count($review['photos']) > 1 ? 'grid-cols-2' : 'grid-cols-1' }}">
                                    @foreach(array_slice($review['photos'], 0, 4) as $photoUrl)
                                        <a href="{{ $review['url'] ?: $photoUrl }}" target="_blank" rel="noopener noreferrer" class="guest-stories__media block aspect-[4/3] overflow-hidden bg-forest/10">
                                            <img
                                                src="{{ $photoUrl }}"
                                                alt="{{ $review['author'] }} — {{ $review['platform'] }} review photo"
                                                class="h-full w-full object-cover transition duration-300 hover:scale-105"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <span class="inline-flex items-center gap-2 text-xs tracking-[0.14em] uppercase text-muted">
                                    <x-platform-logo :platform="$review['platform']" :size="18" />
                                    {{ $review['platform'] }}
                                </span>
                                @if($review['rating'] !== null)
                                    <x-review-stars :rating="$review['rating']" />
                                @endif
                            </div>
                            @if($review['title'] !== '')
                                <p class="font-display text-xl text-charcoal mb-2">{{ $review['title'] }}</p>
                            @endif
                            <p class="font-display text-2xl text-charcoal leading-snug">“{{ $review['text'] }}”</p>
                        </div>
                        <footer class="mt-6 pt-4 border-t border-forest/15 text-sm text-muted flex flex-wrap items-center justify-between gap-2">
                            <span>
                                <span class="text-charcoal">{{ $review['author'] }}</span>
                                @if($review['date'] !== '')
                                    · {{ $review['date'] }}
                                @endif
                            </span>
                            @if($review['url'] !== '')
                                <a href="{{ $review['url'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-forest transition">Read on {{ $review['platform'] }}</a>
                            @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        @endif

        <div class="guest-stories grid gap-8 md:grid-cols-2 lg:grid-cols-3">
            @forelse($reviews as $review)
                <blockquote class="guest-stories__card reveal {{ $review->coverUrl() ? 'guest-stories__card--photo' : '' }}">
                    @if($review->coverUrl())
                        <div class="guest-stories__media aspect-[4/3] overflow-hidden bg-forest/10 mb-6">
                            <img
                                src="{{ $review->coverThumbUrl() ?: $review->coverUrl() }}"
                                alt="{{ $review->guest_name }}"
                                class="h-full w-full object-cover"
                                loading="lazy"
                                decoding="async"
                            >
                        </div>
                    @endif
                    <p class="font-display text-2xl md:text-3xl text-charcoal leading-snug">“{{ $review->quote }}”</p>
                    <footer class="mt-6 pt-4 border-t border-forest/15 text-sm text-muted">
                        <span class="text-charcoal">{{ $review->guest_name }}</span>
                        @if($review->guest_country)
                            · {{ $review->guest_country }}
                        @endif
                        @if($review->journey)
                            · <a href="{{ route('journeys.show', $review->journey) }}" class="hover:text-forest transition">{{ $review->journey->name }}</a>
                        @endif
                    </footer>
                </blockquote>
            @empty
                @unless($hasPlatformReviews)
                    <p class="text-muted text-center md:col-span-2 lg:col-span-3">Guest stories will appear here soon.</p>
                @endunless
            @endforelse
        </div>

        <div class="mt-14 flex flex-wrap items-center justify-center gap-4">
            <a href="{{ route('contact') }}" class="btn-outline-dark">Speak to a specialist</a>
            <a href="{{ route('plan') }}" class="btn-primary">Plan your journey</a>
        </div>
    </div>
</section>
@endsection
