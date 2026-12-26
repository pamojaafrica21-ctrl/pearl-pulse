@props([
    'author' => 'Guest',
    'avatar' => null,
    'date' => '',
    'rating' => null,
    'title' => '',
    'text' => '',
    'url' => '',
    'platform' => null,
    'photos' => [],
    'verified' => false,
    'clamp' => true,
    'linkLabel' => 'Read more',
])

@php
    $authorName = trim((string) $author);
    $initial = mb_strtoupper(mb_substr($authorName, 0, 1)) ?: 'G';
    $filledStars = $rating !== null ? (int) round((float) $rating) : null;
    $photoList = is_array($photos) ? array_values(array_filter($photos, fn ($p) => is_string($p) && $p !== '')) : [];
    $maxPhotos = $clamp ? 2 : 4;
    $avatarUrl = is_string($avatar) && $avatar !== '' && ! str_contains(strtolower($avatar), 'default-avatar')
        ? $avatar
        : null;
    $palettes = [
        ['bg' => '#dce7e1', 'fg' => '#214536'],
        ['bg' => '#ede4d5', 'fg' => '#5c4627'],
        ['bg' => '#e3e8e2', 'fg' => '#334d39'],
        ['bg' => '#e8dfd9', 'fg' => '#5e3d2d'],
        ['bg' => '#dde4e8', 'fg' => '#2b4352'],
    ];
    $palette = $palettes[abs(crc32($authorName)) % count($palettes)];
@endphp

<article class="gr-card">
    <div class="gr-card__body">
        <header class="gr-card__head">
            <div class="gr-card__author-wrap">
                @if($avatarUrl)
                    <div x-data="{ imgFailed: false }" class="shrink-0">
                        <img
                            x-show="!imgFailed"
                            x-on:error="imgFailed = true"
                            src="{{ $avatarUrl }}"
                            alt=""
                            class="gr-card__avatar"
                            loading="lazy"
                            decoding="async"
                            referrerpolicy="no-referrer"
                        >
                        <span
                            x-show="imgFailed"
                            x-cloak
                            class="gr-card__avatar gr-card__avatar--initial"
                            style="background: {{ $palette['bg'] }}; color: {{ $palette['fg'] }};"
                            aria-hidden="true"
                        >{{ $initial }}</span>
                    </div>
                @else
                    <span
                        class="gr-card__avatar gr-card__avatar--initial"
                        style="background: {{ $palette['bg'] }}; color: {{ $palette['fg'] }};"
                        aria-hidden="true"
                    >{{ $initial }}</span>
                @endif
                <div class="gr-card__meta">
                    <p class="gr-card__author">{{ $author }}</p>
                    @if($date !== '')
                        <p class="gr-card__date">{{ $date }}</p>
                    @endif
                </div>
            </div>

            @if($platform)
                <span class="gr-card__platform" title="{{ $platform }}">
                    <x-platform-logo :platform="$platform" :size="24" />
                </span>
            @endif
        </header>

        @if($filledStars !== null || $verified)
            <div class="gr-card__rating-row">
                @if($filledStars !== null)
                    <span class="gr-card__stars" role="img" aria-label="Rated {{ number_format((float) $rating, 1) }} out of 5">
                        @for($i = 1; $i <= 5; $i++)
                            <svg viewBox="0 0 24 24" class="gr-card__star {{ $i <= $filledStars ? 'is-filled' : '' }}" focusable="false" aria-hidden="true">
                                <path d="M12 2.5l2.85 6.15 6.65.72-4.95 4.55 1.35 6.55L12 17.2l-5.9 3.27 1.35-6.55L2.5 9.37l6.65-.72L12 2.5z"/>
                            </svg>
                        @endfor
                    </span>
                @endif

                @if($verified)
                    <span class="gr-card__verified" title="Verified review" aria-label="Verified review">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true">
                            <path d="M12 2l2.39 1.72 2.94-.06 1.07 2.74 2.38 1.74-.86 2.82L21 13.78l-1.92 2.22.07 2.94-2.74 1.07L14.67 22.4 11.85 21.54 9 22.4l-1.74-2.39-2.74-1.07.07-2.94L2.67 13.78l1.08-2.82-.86-2.82 2.38-1.74 1.07-2.74 2.94.06L12 2zm-1.1 13.5l5.15-5.15-1.41-1.41-3.74 3.74-1.79-1.79-1.41 1.41 3.2 3.2z"/>
                        </svg>
                    </span>
                @endif
            </div>
        @endif

        @if($title !== '')
            <h3 class="gr-card__title">{{ $title }}</h3>
        @endif

        @if($text !== '')
            <p class="gr-card__text {{ $clamp ? 'gr-card__text--clamp' : '' }}">{{ $text }}</p>
        @endif

        @if($photoList !== [])
            <div class="gr-card__photos {{ count($photoList) > 1 ? 'gr-card__photos--multi' : '' }}">
                @foreach(array_slice($photoList, 0, $maxPhotos) as $photoUrl)
                    <a
                        href="{{ $url ?: $photoUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="gr-card__photo"
                    >
                        <img
                            src="{{ $photoUrl }}"
                            alt="{{ $author }} review photo"
                            loading="lazy"
                            decoding="async"
                        >
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <footer class="gr-card__footer">
        @if($url !== '')
            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="gr-card__more">{{ $linkLabel }}</a>
        @else
            <span></span>
        @endif
        <span class="gr-card__quote-mark" aria-hidden="true">“</span>
    </footer>
</article>
