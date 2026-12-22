@extends('layouts.public')

@section('title', 'True Pulse | Pearl Pulse Safaris')
@section('meta_description', 'Real guests, real moments — live from Instagram. See posts and reels from travellers on private Pearl Pulse safaris across Uganda, Rwanda, Kenya and Tanzania.')

@section('content')
<section class="bg-beige pt-16 pb-20">
    <div class="mx-auto max-w-7xl px-5 lg:px-8">
        <p class="section-eyebrow">True Pulse</p>
        <h1 class="font-display text-4xl md:text-5xl text-charcoal mb-8">Real guests. Real moments.</h1>
        <livewire:true-pulse-viewer :limit="0" :show-title="false" />
    </div>
</section>

<x-page-cta heading="Your journey could be here" text="Share your journey — tag us on Instagram or write to us." button="Plan your journey" :href="route('plan')" />
@endsection
