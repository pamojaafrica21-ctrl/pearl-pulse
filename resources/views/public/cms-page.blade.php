@extends('layouts.public')

@section('title', $page->seoTitle())
@section('meta_description', \Illuminate\Support\Str::limit($page->seoDescription() ?: strip_tags($page->content), 160))

@section('content')
<section class="surface surface--beige pt-16 pb-20 lg:pt-20">
    <div class="mx-auto max-w-3xl px-5 lg:px-8">
        <div class="reveal">
            @if(!empty($eyebrow))
                <p class="section-eyebrow">{{ $eyebrow }}</p>
            @endif
            <h1 class="font-display text-5xl text-charcoal leading-tight">{{ $page->title }}</h1>
        </div>

        <div class="prose-safari mt-10 reveal">{!! $page->content !!}</div>

        <div class="mt-12 flex flex-wrap gap-3 reveal">
            <a href="{{ route('contact') }}" class="btn-primary">Speak to a specialist</a>
            <a href="{{ route('faqs.index') }}" class="btn-outline">Browse FAQs</a>
        </div>
    </div>
</section>
@endsection
