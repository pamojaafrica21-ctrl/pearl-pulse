@props(['items' => []])

{{-- Structured data only (no visible markup). $items = [['label' => 'Destinations', 'href' => route(...)], ..., ['label' => 'Current page']] --}}
@if(count($items))
@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => collect([['label' => 'Home', 'href' => url('/')]])->concat($items)->values()->map(fn ($item, $i) => [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'name' => $item['label'],
        'item' => $item['href'] ?? url()->current(),
    ])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endpush
@endif
