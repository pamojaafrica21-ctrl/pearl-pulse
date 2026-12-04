<?php

namespace App\Models;

use App\Models\Concerns\HasCover;
use App\Models\Concerns\HasGallery;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasVideo;
use App\Models\Concerns\Publishable;
use App\Services\ImageUploader;
use App\Services\VideoUploader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Journey extends Model
{
    use HasCover, HasGallery, HasSeo, HasVideo, Publishable;

    protected $fillable = [
        'name',
        'slug',
        'subtitle',
        'teaser',
        'overview',
        'days',
        'duration_label',
        'itinerary',
        'highlights',
        'included',
        'not_included',
        'best_time',
        'pace',
        'vehicle',
        'tiers',
        'route_stops',
        'season_tags',
        'practical',
        'price_mode',
        'price_from',
        'map_embed_url',
        'is_signature',
        'is_multi_country',
        'is_featured',
        'cover_path',
        'video_path',
        'video_url',
        'meta_title',
        'meta_description',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'itinerary' => 'array',
            'highlights' => 'array',
            'included' => 'array',
            'not_included' => 'array',
            'tiers' => 'array',
            'route_stops' => 'array',
            'season_tags' => 'array',
            'is_signature' => 'boolean',
            'is_multi_country' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class, 'journey_country');
    }

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class, 'journey_destination');
    }

    public function experiences(): BelongsToMany
    {
        return $this->belongsToMany(Experience::class, 'journey_experience');
    }

    public function stays(): BelongsToMany
    {
        return $this->belongsToMany(Stay::class)
            ->withPivot(['tier', 'nights', 'sort_order'])
            ->orderBy('journey_stay.sort_order');
    }

    /**
     * Enabled tier keys, e.g. ['essential', 'premium'].
     *
     * @return list<string>
     */
    public function tierKeys(): array
    {
        $tiers = array_values(array_intersect(['essential', 'premium'], (array) ($this->tiers ?? [])));

        return $tiers !== [] ? $tiers : ['essential', 'premium'];
    }

    public function tiersLabel(): string
    {
        return collect($this->tierKeys())->map(fn ($t) => ucfirst($t))->implode(' · ');
    }

    /**
     * Route stops with a clean shape: name, nights, lat, lng.
     *
     * @return list<array{name: string, nights: int|null, lat: float|null, lng: float|null}>
     */
    public function routeStops(): array
    {
        return collect($this->route_stops ?? [])
            ->filter(fn ($stop) => trim((string) ($stop['name'] ?? '')) !== '')
            ->map(fn ($stop) => [
                'name' => trim((string) $stop['name']),
                'nights' => isset($stop['nights']) && $stop['nights'] !== '' ? (int) $stop['nights'] : null,
                'lat' => isset($stop['lat']) && $stop['lat'] !== '' ? (float) $stop['lat'] : null,
                'lng' => isset($stop['lng']) && $stop['lng'] !== '' ? (float) $stop['lng'] : null,
            ])
            ->values()
            ->all();
    }

    public function hasRouteCoordinates(): bool
    {
        return collect($this->routeStops())->contains(fn ($s) => $s['lat'] !== null && $s['lng'] !== null);
    }

    /**
     * "Entebbe → Bwindi → Queen Elizabeth → Entebbe"
     */
    public function routeLine(): string
    {
        $names = collect($this->routeStops())->pluck('name')->all();

        if ($names === []) {
            $names = $this->destinations->pluck('name')->all();
        }

        return implode(' → ', $names);
    }

    /**
     * Stays visible for a tier ("both" appears in every tier).
     */
    public function staysForTier(string $tier)
    {
        return $this->stays->filter(fn ($stay) => in_array($stay->pivot->tier ?? 'both', [$tier, 'both'], true))->values();
    }

    public function seasonLabel(): ?string
    {
        $tags = array_filter((array) ($this->season_tags ?? []));

        return $tags !== [] ? implode(' · ', $tags) : null;
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function faqs(): MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable')->orderBy('sort_order');
    }

    public function scopeSignature(Builder $query): Builder
    {
        return $query->where('is_signature', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function priceLabel(): string
    {
        return match ($this->price_mode) {
            'tailored' => 'Tailored to your journey',
            'proposal' => 'Request a private proposal',
            default => $this->price_from ?: 'From — on request',
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function itineraryDays(): array
    {
        return array_values($this->itinerary ?? []);
    }

    /**
     * Stay IDs referenced inside the day-by-day itinerary.
     *
     * @return list<int>
     */
    public function itineraryStayIds(): array
    {
        return collect($this->itineraryDays())
            ->pluck('stay_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function dayImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return app(ImageUploader::class)->url($path);
    }

    public function dayImageThumbUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return app(ImageUploader::class)->thumbUrl($path) ?: $this->dayImageUrl($path);
    }

    /**
     * Storage paths for a day — supports legacy single `image_path` and `image_paths[]`.
     *
     * @param  array<string, mixed>  $day
     * @return list<string>
     */
    public function dayImagePaths(array $day): array
    {
        $paths = [];

        if (! empty($day['image_paths']) && is_array($day['image_paths'])) {
            foreach ($day['image_paths'] as $path) {
                $path = trim((string) $path);
                if ($path !== '') {
                    $paths[] = $path;
                }
            }
        }

        if (! empty($day['image_path'])) {
            $legacy = trim((string) $day['image_path']);
            if ($legacy !== '') {
                array_unshift($paths, $legacy);
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param  array<string, mixed>  $day
     * @return list<string>
     */
    public function dayImageUrls(array $day): array
    {
        return array_values(array_filter(array_map(
            fn (string $path) => $this->dayImageUrl($path),
            $this->dayImagePaths($day)
        )));
    }

    /**
     * @param  array<string, mixed>  $day
     */
    public function dayVideoUrl(array $day): ?string
    {
        if (! empty($day['video_path'])) {
            return app(VideoUploader::class)->url((string) $day['video_path']);
        }

        $url = trim((string) ($day['video_url'] ?? ''));

        return $url !== '' ? $url : null;
    }

    /**
     * @param  array<string, mixed>  $day
     */
    public function dayStayLabel(array $day, ?Stay $stay = null): ?string
    {
        if ($stay) {
            return $stay->name;
        }

        $name = trim((string) ($day['stay_name'] ?? ''));

        return $name !== '' ? $name : null;
    }

    /**
     * @param  array<string, mixed>  $day
     * @return list<string>
     */
    public function dayMeals(array $day): array
    {
        $meals = $day['meals'] ?? [];

        if (is_string($meals)) {
            $meals = array_map('trim', explode(',', $meals));
        }

        return array_values(array_intersect(['B', 'L', 'D'], $meals));
    }

    /**
     * @param  list<string>  $codes
     */
    public function mealsLabel(array $codes): string
    {
        $map = ['B' => 'Breakfast', 'L' => 'Lunch', 'D' => 'Dinner'];

        return collect($codes)
            ->map(fn ($code) => $map[$code] ?? $code)
            ->filter()
            ->implode(' · ');
    }
}
