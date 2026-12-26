<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Fetches actual guest reviews from the Google Places API and the
 * Tripadvisor Terra API. Credentials and listing IDs are managed in
 * Admin → Site settings (Reviews — Google & Tripadvisor). Results are
 * cached for six hours; nothing is fetched until both the listing ID
 * and API key for a platform are set.
 */
class PlatformReviewService
{
    public function __construct(protected SettingService $settings) {}

    /**
     * @return array{
     *     google: ?array{rating: ?float, count: ?int, url: string, name: string},
     *     tripadvisor: ?array{rating: ?float, count: ?int, url: string, name: string},
     *     reviews: list<array{platform: string, author: string, avatar: ?string, rating: ?float, date: string, title: string, text: string, url: string, photos: list<string>}>
     * }
     */
    public function summary(): array
    {
        $fingerprint = substr(hash('sha256', implode('|', [
            (string) $this->settings->get('review_google_place_id', ''),
            (string) $this->settings->get('review_google_api_key', ''),
            (string) $this->settings->get('review_tripadvisor_location_id', ''),
            (string) $this->settings->get('review_tripadvisor_api_key', ''),
        ])), 0, 16);

        $cacheKey = 'platform_reviews:'.$fingerprint;
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $result = $this->fetch();

        if ($result['google'] !== null || $result['tripadvisor'] !== null || $result['reviews'] !== []) {
            Cache::put($cacheKey, $result, now()->addHours(6));
        }

        return $result;
    }

    public function configured(string $platform): bool
    {
        return match ($platform) {
            'google' => trim((string) $this->settings->get('review_google_place_id', '')) !== ''
                && trim((string) $this->settings->get('review_google_api_key', '')) !== '',
            'tripadvisor' => trim((string) $this->settings->get('review_tripadvisor_location_id', '')) !== ''
                && trim((string) $this->settings->get('review_tripadvisor_api_key', '')) !== '',
            default => false,
        };
    }

    protected function fetch(): array
    {
        $google = $this->configured('google') ? $this->fetchGoogle() : null;
        $tripadvisor = $this->configured('tripadvisor') ? $this->fetchTripadvisor() : null;

        return [
            'google' => $google['summary'] ?? null,
            'tripadvisor' => $tripadvisor['summary'] ?? null,
            'reviews' => $this->interleave($google['reviews'] ?? [], $tripadvisor['reviews'] ?? []),
        ];
    }

    protected function fetchGoogle(): ?array
    {
        $placeId = trim((string) $this->settings->get('review_google_place_id', ''));
        $apiKey = trim((string) $this->settings->get('review_google_api_key', ''));

        try {
            $response = Http::acceptJson()
                ->timeout(8)
                ->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'displayName,rating,userRatingCount,googleMapsUri,reviews',
                ])
                ->get('https://places.googleapis.com/v1/places/'.urlencode($placeId));

            if (! $response->successful()) {
                Log::warning('Google Places review fetch failed', ['status' => $response->status()]);

                return null;
            }

            $data = $response->json();
            $platformUrl = (string) ($data['googleMapsUri'] ?? $this->settings->get('review_google_url', ''));

            $reviews = collect($data['reviews'] ?? [])
                ->map(function (array $review) use ($platformUrl) {
                    $text = trim((string) ($review['text']['text'] ?? $review['originalText']['text'] ?? ''));
                    if ($text === '') {
                        return null;
                    }

                    return [
                        'platform' => 'Google',
                        'author' => (string) ($review['authorAttribution']['displayName'] ?? 'Google guest'),
                        'avatar' => $review['authorAttribution']['photoUri'] ?? null,
                        'rating' => isset($review['rating']) ? (float) $review['rating'] : null,
                        'date' => (string) ($review['relativePublishTimeDescription'] ?? $this->formatDate($review['publishTime'] ?? null)),
                        'title' => '',
                        'text' => $text,
                        'url' => (string) ($review['authorAttribution']['uri'] ?? $platformUrl),
                        'photos' => [],
                    ];
                })
                ->filter()
                ->values()
                ->all();

            return [
                'summary' => [
                    'rating' => isset($data['rating']) ? (float) $data['rating'] : null,
                    'count' => isset($data['userRatingCount']) ? (int) $data['userRatingCount'] : null,
                    'url' => $platformUrl,
                    'name' => (string) ($data['displayName']['text'] ?? 'Pearl Pulse Safaris'),
                ],
                'reviews' => $reviews,
            ];
        } catch (\Throwable $e) {
            Log::warning('Google Places review fetch error', ['message' => $e->getMessage()]);

            return null;
        }
    }

    protected function fetchTripadvisor(): ?array
    {
        $locationId = trim((string) $this->settings->get('review_tripadvisor_location_id', ''));
        $apiKey = trim((string) $this->settings->get('review_tripadvisor_api_key', ''));
        $base = 'https://terra.tripadvisor.com/api/locations/'.urlencode($locationId);

        try {
            $headers = [
                'X-API-Key' => $apiKey,
            ];

            $details = Http::acceptJson()
                ->withHeaders($headers)
                ->timeout(8)
                ->get($base, ['version' => 1]);

            $reviewsResponse = Http::acceptJson()
                ->withHeaders($headers)
                ->timeout(8)
                ->get($base.'/reviews', ['version' => 1]);

            if (! $reviewsResponse->successful() && ! $details->successful()) {
                Log::warning('Tripadvisor review fetch failed', [
                    'details_status' => $details->status(),
                    'reviews_status' => $reviewsResponse->status(),
                ]);

                return null;
            }

            $detailData = $details->successful() ? (array) $details->json() : [];
            $platformUrl = (string) (
                data_get($detailData, 'urls.tripadvisor.main')
                ?? $this->settings->get('review_tripadvisor_url', '')
            );
            $rating = data_get($detailData, 'traveler_ratings.overall.rating');
            $count = data_get($detailData, 'traveler_ratings.overall.count');
            $name = $this->extractLocalizedText($detailData['names'] ?? null);

            $reviews = collect($reviewsResponse->successful() ? ($reviewsResponse->json('data') ?? []) : [])
                ->map(function (array $review) use ($platformUrl) {
                    $text = $this->extractLocalizedText($review['text'] ?? null);
                    if ($text === '') {
                        return null;
                    }

                    $photos = collect($review['photos'] ?? [])
                        ->map(fn ($photo) => is_array($photo) ? ($photo['original_size_url'] ?? null) : null)
                        ->filter(fn ($url) => is_string($url) && $url !== '')
                        ->values()
                        ->all();

                    $avatar = data_get($review, 'user.avatar_url.url');
                    if (is_string($avatar) && str_contains(strtolower($avatar), 'default-avatar')) {
                        $avatar = null;
                    }

                    return [
                        'platform' => 'Tripadvisor',
                        'author' => (string) (data_get($review, 'user.username') ?? 'Tripadvisor guest'),
                        'avatar' => $avatar,
                        'rating' => isset($review['rating']) ? (float) $review['rating'] : null,
                        'date' => $this->formatDate($review['publish_ts'] ?? $review['travel_date'] ?? null),
                        'title' => $this->extractLocalizedText($review['title'] ?? null),
                        'text' => $text,
                        'url' => (string) ($review['url'] ?? $platformUrl),
                        'photos' => $photos,
                    ];
                })
                ->filter()
                ->values()
                ->all();

            return [
                'summary' => [
                    'rating' => $rating !== null ? (float) $rating : null,
                    'count' => $count !== null ? (int) $count : null,
                    'url' => $platformUrl,
                    'name' => $name !== '' ? $name : 'Pearl Pulse Safaris',
                ],
                'reviews' => $reviews,
            ];
        } catch (\Throwable $e) {
            Log::warning('Tripadvisor review fetch error', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Extract text from Tripadvisor Terra's localized arrays
     * (e.g. [['language' => 'en', 'value' => '...', 'primary' => true]]).
     */
    protected function extractLocalizedText(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }

        if (! is_array($value) || $value === []) {
            return '';
        }

        $primary = collect($value)->first(fn ($item) => is_array($item) && ! empty($item['primary']));
        if (is_array($primary) && is_string($primary['value'] ?? null)) {
            return trim($primary['value']);
        }

        $english = collect($value)->first(fn ($item) => is_array($item) && ($item['language'] ?? null) === 'en');
        if (is_array($english) && is_string($english['value'] ?? null)) {
            return trim($english['value']);
        }

        $first = reset($value);

        return is_array($first) && is_string($first['value'] ?? null) ? trim($first['value']) : '';
    }

    /**
     * Alternate reviews from each platform, prioritizing Tripadvisor first.
     */
    protected function interleave(array $google, array $tripadvisor, int $limit = 6): array
    {
        $mixed = [];
        $max = max(count($google), count($tripadvisor));

        for ($i = 0; $i < $max && count($mixed) < $limit; $i++) {
            if (isset($tripadvisor[$i])) {
                $mixed[] = $tripadvisor[$i];
            }
            if (count($mixed) < $limit && isset($google[$i])) {
                $mixed[] = $google[$i];
            }
        }

        return $mixed;
    }

    protected function formatDate(mixed $value): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }

        try {
            return Carbon::parse($value)->format('M Y');
        } catch (\Throwable) {
            return Str::limit($value, 20, '');
        }
    }
}
