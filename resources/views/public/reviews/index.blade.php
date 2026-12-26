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
            <div class="pp-voices__grid reveal">
                @foreach($platformReviewList as $review)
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
                        :clamp="false"
                        :link-label="'View on '.($review['platform'] ?? 'source')"
                    />
                @endforeach
            </div>
        @else
            <div class="pp-voices__grid reveal">
                @forelse($reviews as $review)
                    <x-guest-review-card
                        :author="$review->guest_name"
                        :avatar="$review->coverThumbUrl() ?: $review->coverUrl()"
                        :date="$review->guest_country ?? ''"
                        :rating="5"
                        :title="$review->journey?->name ?? ''"
                        :text="$review->quote"
                        :url="$review->journey ? route('journeys.show', $review->journey) : ''"
                        :photos="$review->coverUrl() ? [$review->coverUrl()] : []"
                        :verified="false"
                        :clamp="false"
                        :link-label="$review->journey ? 'View journey' : 'Read more'"
                    />
                @empty
                    <p class="text-muted text-center md:col-span-2 lg:col-span-3">Guest stories will appear here soon.</p>
                @endforelse
            </div>
        @endif

        <div class="mt-14 flex flex-wrap items-center justify-center gap-4">
            <a href="{{ route('contact') }}" class="btn-outline-dark">Speak to a specialist</a>
            <a href="{{ route('plan') }}" class="btn-primary">Plan your journey</a>
        </div>
    </div>
</section>
@endsection
