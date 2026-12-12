@extends('layouts.public')

@section('title', $article->seoTitle())
@section('meta_description', \Illuminate\Support\Str::limit($article->seoDescription(), 160))
@section('og_image', $article->coverUrl() ?: '')
@section('og_type', 'article')

@section('content')
<x-schema-breadcrumbs :items="[['label' => 'Insiders', 'href' => route('insiders.index')], ['label' => $article->title]]" />
@push('head')
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => \Illuminate\Support\Str::limit($article->title, 110, ''),
    'description' => \Illuminate\Support\Str::limit($article->seoDescription(), 200),
    'image' => $article->coverUrl() ? url($article->coverUrl()) : null,
    'datePublished' => optional($article->published_at ?? $article->created_at)->toAtomString(),
    'dateModified' => optional($article->updated_at)->toAtomString(),
    'mainEntityOfPage' => url()->current(),
    'author' => ['@type' => 'Organization', 'name' => config('app.name')],
    'publisher' => ['@type' => 'Organization', 'name' => config('app.name'), 'url' => url('/')],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endpush
<article class="bg-beige pt-16 pb-20">
    <div class="mx-auto max-w-3xl px-5 lg:px-8">
        <p class="text-xs tracking-[0.22em] uppercase text-muted">{{ $article->typeLabel() }}</p>
        <h1 class="font-display text-4xl md:text-6xl text-charcoal mt-3">{{ $article->title }}</h1>
        @if($article->excerpt)
            <p class="mt-4 text-lg text-muted">{{ $article->excerpt }}</p>
        @endif
        @if($article->coverUrl())
            <img src="{{ $article->coverUrl() }}" alt="{{ $article->title }}" class="mt-10 w-full aspect-[16/9] object-cover">
        @endif
        <div class="prose-safari mt-10">{!! $article->body !!}</div>
    </div>
</article>
@if($more->isNotEmpty())
<section class="bg-beige pb-16">
    <div class="mx-auto max-w-3xl px-5 lg:px-8">
        <h2 class="font-display text-3xl text-charcoal mb-6">More from Insiders</h2>
        <div class="space-y-4">
            @foreach($more as $item)
                <a href="{{ route('insiders.show', $item) }}" class="block text-charcoal hover:text-muted">{{ $item->title }}</a>
            @endforeach
        </div>
    </div>
</section>
@endif
<x-page-cta heading="Still planning?" text="Ask us about your journey." />
@endsection
