@extends('layouts.public')

@section('title', $heading.' | Pearl Pulse Safaris')
@section('meta_description', 'Browse sample private safari itineraries across Uganda, Rwanda, Kenya and Tanzania — gorilla trekking, big-five safaris and more — then tailor any journey to you.')

@section('content')
@php
    $filterUrl = function (string $key, ?string $value) use ($type) {
        $query = request()->except(['page', $key]);
        if ($value !== null && $value !== '') {
            $query[$key] = $value;
        }

        return route('journeys.index', $query);
    };

    $filterDefs = [
        'country' => [
            'label' => 'Country',
            'options' => $countries->mapWithKeys(fn ($c) => [$c->slug => $c->name])->all(),
        ],
        'duration' => [
            'label' => 'Duration',
            'options' => collect($durationBuckets)->map(fn ($b) => $b['label'])->all(),
        ],
        'experience' => [
            'label' => 'Experience',
            'options' => $experiences->mapWithKeys(fn ($e) => [$e->slug => $e->name])->all(),
        ],
        'season' => [
            'label' => 'Best season',
            'options' => $seasons->mapWithKeys(fn ($s) => [$s => $s])->all(),
        ],
        'pace' => [
            'label' => 'Pace',
            'options' => $paces->mapWithKeys(fn ($p) => [$p => $p])->all(),
        ],
    ];
    $count = $journeys->count();
@endphp

<section class="pp-listhead">
    <div class="pp-wrap">
        <p class="pp-eyebrow">Journeys</p>
        <h1 class="pp-title">{{ $heading }}</h1>
        <p class="pp-lead">Starting points, not fixed departures. Open one for the full day by day, or ask us to rewrite it around you.</p>
    </div>
</section>

<div x-data="{ view: 'list', open: null }" @keydown.escape.window="open = null" @click.outside="open = null">
    <div class="pp-listhead" style="padding-block:0 0">
        <div class="pp-wrap">
            <div class="pp-filters">
                <div class="pp-filters__group">
                    @foreach($filterDefs as $key => $def)
                        @php $current = $filters[$key] ?? ''; @endphp
                        <div class="pp-filter">
                            <button
                                type="button"
                                class="pp-filter__btn {{ $current !== '' ? 'is-set' : '' }}"
                                @click.stop="open = open === '{{ $key }}' ? null : '{{ $key }}'"
                                :aria-expanded="(open === '{{ $key }}').toString()"
                            >
                                {{ $current !== '' ? ($def['options'][$current] ?? $def['label']) : $def['label'] }}
                            </button>
                            <div class="pp-filter__menu" x-show="open === '{{ $key }}'" x-cloak>
                                <a href="{{ $filterUrl($key, null) }}" class="{{ $current === '' ? 'is-active' : '' }}">Any</a>
                                @foreach($def['options'] as $value => $label)
                                    <a href="{{ $filterUrl($key, (string) $value) }}" class="{{ $current === (string) $value ? 'is-active' : '' }}">{{ $label }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    @if(array_filter($filters) !== [] || $type !== '')
                        <a href="{{ route('journeys.index') }}" class="pp-filter__btn">Clear</a>
                    @endif
                </div>
                <div class="pp-filters__aside">
                    <button type="button" class="pp-toggle" :class="{ 'is-active': view === 'list' }" @click="view = 'list'">List</button>
                    <button type="button" class="pp-toggle" :class="{ 'is-active': view === 'map' }" @click="view = 'map'; $nextTick(() => window.dispatchEvent(new CustomEvent('pp-map-show')))">Map</button>
                    <span>{{ $count }} {{ $count === 1 ? 'journey' : 'journeys' }}</span>
                </div>
            </div>
        </div>
    </div>

    <section class="pp-jlist" x-show="view === 'list'">
        <div class="pp-wrap reveal-stagger">
            @forelse($journeys as $journey)
                <x-journey-card :journey="$journey" variant="row" :level="2" />
            @empty
                <p class="pp-empty">No journeys match these filters. <a href="{{ route('journeys.index') }}" class="pp-link pp-link--small">Clear filters</a> or <a href="{{ route('plan') }}" class="pp-link pp-link--small">plan a journey</a> with us.</p>
            @endforelse
        </div>
    </section>

    <section class="pp-jlist" x-show="view === 'map'" x-cloak>
        <div class="pp-wrap">
            <div class="pp-journeys-map" data-journeys-map data-journeys="{{ json_encode($mapStops) }}"></div>
        </div>
    </section>
</div>

<x-page-cta heading="Tell us what you are dreaming about" text="We will design the journey around you." />
@endsection
