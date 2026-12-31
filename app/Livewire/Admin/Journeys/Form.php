<?php

namespace App\Livewire\Admin\Journeys;

use App\Livewire\Admin\Support\ManagesVideoUpload;
use App\Models\Country;
use App\Models\Destination;
use App\Models\Experience;
use App\Models\Journey;
use App\Models\Stay;
use App\Services\ImageUploader;
use App\Services\VideoUploader;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use ManagesVideoUpload, WithFileUploads;

    public ?Journey $journey = null;

    public string $name = '';

    public string $slug = '';

    public string $subtitle = '';

    public string $teaser = '';

    public string $overview = '';

    public ?int $days = null;

    public string $duration_label = '';

    public string $best_time = '';

    public string $practical = '';

    public string $pace = 'Unhurried';

    public string $vehicle = 'Private vehicle';

    /** @var list<string> */
    public array $tiers = ['essential', 'premium'];

    public string $seasonTagsLine = '';

    /** @var list<array{name: string, nights: mixed, lat: mixed, lng: mixed}> */
    public array $routeStops = [];

    /** @var array<int|string, array{tier: string, nights: mixed, sort_order: mixed}> */
    public array $stayMeta = [];

    public string $price_mode = 'from';

    public string $price_from = '';

    public string $map_embed_url = '';

    public bool $is_signature = false;

    public bool $is_multi_country = false;

    public bool $is_featured = false;

    public string $status = 'draft';

    public int $sort_order = 0;

    public string $meta_title = '';

    public string $meta_description = '';

    public array $countryIds = [];

    public array $destinationIds = [];

    public array $experienceIds = [];

    public array $stayIds = [];

    public array $itineraryDays = [];

    /** @var array<int, mixed> Multiple new uploads keyed by day index */
    public array $dayImageUploads = [];

    public $cover;

    public string $includedLines = '';

    public string $notIncludedLines = '';

    public function mount(?Journey $journey = null): void
    {
        if ($journey?->exists) {
            $this->journey = $journey;
            $this->name = $journey->name;
            $this->slug = $journey->slug;
            $this->subtitle = (string) $journey->subtitle;
            $this->teaser = (string) $journey->teaser;
            $this->overview = (string) $journey->overview;
            $this->days = $journey->days;
            $this->duration_label = (string) $journey->duration_label;
            $this->best_time = (string) $journey->best_time;
            $this->practical = (string) $journey->practical;
            $this->pace = (string) ($journey->pace ?? 'Unhurried');
            $this->vehicle = (string) ($journey->vehicle ?? 'Private vehicle');
            $this->tiers = $journey->tierKeys();
            $this->seasonTagsLine = implode(', ', array_filter((array) $journey->season_tags));
            $this->routeStops = collect($journey->route_stops ?? [])->map(fn ($s) => [
                'name' => (string) ($s['name'] ?? ''),
                'nights' => $s['nights'] ?? '',
                'lat' => $s['lat'] ?? '',
                'lng' => $s['lng'] ?? '',
            ])->values()->all();
            foreach ($journey->stays as $stay) {
                $this->stayMeta[$stay->id] = [
                    'tier' => (string) ($stay->pivot->tier ?? 'both'),
                    'nights' => $stay->pivot->nights ?? '',
                    'sort_order' => (int) ($stay->pivot->sort_order ?? 0),
                ];
            }
            $this->price_mode = $journey->price_mode;
            $this->price_from = (string) $journey->price_from;
            $this->map_embed_url = (string) $journey->map_embed_url;
            $this->is_signature = $journey->is_signature;
            $this->is_multi_country = $journey->is_multi_country;
            $this->is_featured = $journey->is_featured;
            $this->status = $journey->status;
            $this->sort_order = (int) $journey->sort_order;
            $this->meta_title = (string) $journey->meta_title;
            $this->meta_description = (string) $journey->meta_description;
            $this->includedLines = implode("\n", $journey->included ?? []);
            $this->notIncludedLines = implode("\n", $journey->not_included ?? []);
            $this->countryIds = $journey->countries()->pluck('countries.id')->all();
            $this->destinationIds = $journey->destinations()->pluck('destinations.id')->all();
            $this->experienceIds = $journey->experiences()->pluck('experiences.id')->all();
            $this->stayIds = $journey->stays()->pluck('stays.id')->all();
            $this->itineraryDays = $this->normalizeDaysForForm($journey->itinerary ?? []);
            $this->loadVideoState($journey);
        }

        if (empty($this->itineraryDays)) {
            $this->itineraryDays = [
                $this->blankDay(1),
                $this->blankDay(2),
            ];
        }
    }

    public function updatedName(string $value): void
    {
        if (! $this->journey) {
            $this->slug = Str::slug($value);
        }
    }

    public function addStop(): void
    {
        $this->routeStops[] = ['name' => '', 'nights' => '', 'lat' => '', 'lng' => ''];
    }

    public function removeStop(int $index): void
    {
        unset($this->routeStops[$index]);
        $this->routeStops = array_values($this->routeStops);
    }

    public function moveStopUp(int $index): void
    {
        if ($index < 1 || ! isset($this->routeStops[$index])) {
            return;
        }

        [$this->routeStops[$index - 1], $this->routeStops[$index]] = [$this->routeStops[$index], $this->routeStops[$index - 1]];
    }

    public function moveStopDown(int $index): void
    {
        if (! isset($this->routeStops[$index + 1])) {
            return;
        }

        [$this->routeStops[$index + 1], $this->routeStops[$index]] = [$this->routeStops[$index], $this->routeStops[$index + 1]];
    }

    public function addDay(): void
    {
        $this->itineraryDays[] = $this->blankDay(count($this->itineraryDays) + 1);
    }

    public function removeDay(int $index): void
    {
        if (! isset($this->itineraryDays[$index])) {
            return;
        }

        unset($this->itineraryDays[$index], $this->dayImageUploads[$index]);
        $this->itineraryDays = array_values($this->itineraryDays);
        $this->dayImageUploads = array_values($this->dayImageUploads);
        $this->renumberDays();
    }

    public function moveDayUp(int $index): void
    {
        if ($index < 1 || ! isset($this->itineraryDays[$index])) {
            return;
        }

        $this->swapDays($index, $index - 1);
    }

    public function moveDayDown(int $index): void
    {
        if (! isset($this->itineraryDays[$index + 1])) {
            return;
        }

        $this->swapDays($index, $index + 1);
    }

    public function removeDayImagePath(int $dayIndex, int $pathIndex): void
    {
        if (! isset($this->itineraryDays[$dayIndex]['image_paths'][$pathIndex])) {
            return;
        }

        $paths = array_values($this->itineraryDays[$dayIndex]['image_paths']);
        unset($paths[$pathIndex]);
        $this->itineraryDays[$dayIndex]['image_paths'] = array_values($paths);
    }

    public function save(ImageUploader $uploader, VideoUploader $videos)
    {
        $this->validate([
            'name' => ['required', 'max:180'],
            'slug' => ['required', Rule::unique('journeys', 'slug')->ignore($this->journey?->id)],
            'price_mode' => ['required', Rule::in(['from', 'tailored', 'proposal'])],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'cover' => ['nullable', 'image', 'max:20480'],
            'pace' => ['nullable', 'string', 'max:60'],
            'vehicle' => ['nullable', 'string', 'max:120'],
            'tiers' => ['array'],
            'tiers.*' => [Rule::in(['essential', 'premium'])],
            'routeStops' => ['array'],
            'routeStops.*.name' => ['nullable', 'string', 'max:120'],
            'routeStops.*.nights' => ['nullable', 'integer', 'min:0', 'max:60'],
            'routeStops.*.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'routeStops.*.lng' => ['nullable', 'numeric', 'between:-180,180'],
            'stayMeta.*.tier' => ['nullable', Rule::in(['essential', 'premium', 'both'])],
            'stayMeta.*.nights' => ['nullable', 'integer', 'min:0', 'max:60'],
            'itineraryDays' => ['array'],
            'itineraryDays.*.title' => ['nullable', 'string', 'max:180'],
            'itineraryDays.*.description' => ['nullable', 'string', 'max:5000'],
            'itineraryDays.*.stay_id' => ['nullable'],
            'itineraryDays.*.stay_name' => ['nullable', 'string', 'max:180'],
            'itineraryDays.*.meals' => ['nullable', 'array'],
            'itineraryDays.*.video_url' => ['nullable', 'string', 'max:500'],
            'dayImageUploads.*' => ['nullable', 'array', 'max:8'],
            'dayImageUploads.*.*' => ['nullable', 'image', 'max:20480'],
            ...$this->videoValidationRules(),
        ]);

        $data = [
            'name' => $this->name,
            'slug' => $this->slug,
            'subtitle' => $this->subtitle ?: null,
            'teaser' => $this->teaser ?: null,
            'overview' => $this->overview ?: null,
            'days' => $this->days,
            'duration_label' => $this->duration_label ?: ($this->days ? $this->days.' days' : null),
            'best_time' => $this->best_time ?: null,
            'practical' => $this->practical ?: null,
            'pace' => $this->pace ?: null,
            'vehicle' => $this->vehicle ?: null,
            'tiers' => array_values(array_intersect(['essential', 'premium'], $this->tiers)) ?: ['essential', 'premium'],
            'season_tags' => array_values(array_filter(array_map('trim', explode(',', $this->seasonTagsLine)))),
            'route_stops' => $this->serializeRouteStops(),
            'price_mode' => $this->price_mode,
            'price_from' => $this->price_from ?: null,
            'map_embed_url' => $this->map_embed_url ?: null,
            'is_signature' => $this->is_signature,
            'is_multi_country' => $this->is_multi_country,
            'is_featured' => $this->is_featured,
            'status' => $this->status,
            'sort_order' => $this->sort_order,
            'meta_title' => $this->meta_title ?: null,
            'meta_description' => $this->meta_description ?: null,
            'included' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $this->includedLines)))),
            'not_included' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $this->notIncludedLines)))),
            'itinerary' => $this->serializeItineraryWithoutImages(),
        ];

        $this->journey = $this->journey?->exists
            ? tap($this->journey)->update($data)
            : Journey::query()->create($data);

        $this->journey->countries()->sync($this->countryIds);
        $this->journey->destinations()->sync($this->destinationIds);
        $this->journey->experiences()->sync($this->experienceIds);
        $staySync = [];
        foreach (array_values($this->stayIds) as $order => $stayId) {
            $meta = $this->stayMeta[$stayId] ?? [];
            $staySync[(int) $stayId] = [
                'tier' => in_array($meta['tier'] ?? 'both', ['essential', 'premium', 'both'], true) ? $meta['tier'] : 'both',
                'nights' => isset($meta['nights']) && $meta['nights'] !== '' ? (int) $meta['nights'] : null,
                'sort_order' => $order,
            ];
        }
        $this->journey->stays()->sync($staySync);

        if ($this->cover) {
            $uploader->delete($this->journey->cover_path);
            $this->journey->update(['cover_path' => $uploader->store($this->cover, 'journeys/'.$this->journey->id)]);
            $this->cover = null;
        }

        $this->persistVideo($this->journey, $videos, 'journeys/'.$this->journey->id.'/video');
        $this->persistDayImages($uploader);

        session()->flash('status', 'Journey saved.');

        return $this->redirect(route('admin.journeys.edit', $this->journey), navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.journeys.form', [
            'uploader' => app(ImageUploader::class),
            'videoUploader' => app(VideoUploader::class),
            'countries' => Country::query()->orderBy('name')->get(),
            'destinations' => Destination::query()->orderBy('name')->get(),
            'experiences' => Experience::query()->orderBy('name')->get(),
            'stays' => Stay::query()->orderBy('name')->get(),
        ])->layout('layouts.admin', ['heading' => $this->journey?->exists ? 'Edit journey' : 'New journey']);
    }

    /**
     * @return list<array{name: string, nights: int|null, lat: float|null, lng: float|null}>
     */
    protected function serializeRouteStops(): array
    {
        return collect($this->routeStops)
            ->filter(fn ($stop) => trim((string) ($stop['name'] ?? '')) !== '')
            ->map(fn ($stop) => [
                'name' => trim((string) $stop['name']),
                'nights' => ($stop['nights'] ?? '') !== '' ? (int) $stop['nights'] : null,
                'lat' => ($stop['lat'] ?? '') !== '' ? (float) $stop['lat'] : null,
                'lng' => ($stop['lng'] ?? '') !== '' ? (float) $stop['lng'] : null,
            ])
            ->values()
            ->all();
    }

    protected function blankDay(int $number): array
    {
        return [
            'day' => $number,
            'title' => '',
            'description' => '',
            'stay_id' => '',
            'stay_name' => '',
            'meals' => [],
            'image_paths' => [],
            'video_url' => '',
        ];
    }

    protected function normalizeDaysForForm(array $days): array
    {
        $normalized = [];

        foreach (array_values($days) as $i => $day) {
            $meals = $day['meals'] ?? [];
            if (is_string($meals)) {
                $meals = array_values(array_filter(array_map('trim', explode(',', $meals))));
            }

            $normalized[] = [
                'day' => (int) ($day['day'] ?? $i + 1),
                'title' => (string) ($day['title'] ?? ''),
                'description' => (string) ($day['description'] ?? ''),
                'stay_id' => isset($day['stay_id']) && $day['stay_id'] !== '' && $day['stay_id'] !== null
                    ? (string) $day['stay_id']
                    : '',
                'stay_name' => (string) ($day['stay_name'] ?? ''),
                'meals' => array_values(array_intersect(['B', 'L', 'D'], $meals)),
                'image_paths' => $this->normalizeDayImagePaths($day),
                'video_url' => (string) ($day['video_url'] ?? ''),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $day
     * @return list<string>
     */
    protected function normalizeDayImagePaths(array $day): array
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

    protected function renumberDays(): void
    {
        foreach ($this->itineraryDays as $i => $day) {
            $this->itineraryDays[$i]['day'] = $i + 1;
        }
    }

    protected function swapDays(int $a, int $b): void
    {
        $tmpDay = $this->itineraryDays[$a];
        $this->itineraryDays[$a] = $this->itineraryDays[$b];
        $this->itineraryDays[$b] = $tmpDay;

        $tmpUploads = $this->dayImageUploads[$a] ?? null;
        $this->dayImageUploads[$a] = $this->dayImageUploads[$b] ?? null;
        $this->dayImageUploads[$b] = $tmpUploads;

        $this->renumberDays();
    }

    protected function serializeItineraryWithoutImages(): array
    {
        $out = [];

        foreach (array_values($this->itineraryDays) as $i => $day) {
            $title = trim((string) ($day['title'] ?? ''));
            $description = trim((string) ($day['description'] ?? ''));
            $stayName = trim((string) ($day['stay_name'] ?? ''));
            $stayId = $day['stay_id'] ?? '';
            $meals = array_values(array_intersect(['B', 'L', 'D'], $day['meals'] ?? []));
            $imagePaths = $this->normalizeDayImagePaths($day);
            $videoUrl = trim((string) ($day['video_url'] ?? ''));

            if ($title === '' && $description === '' && $stayName === '' && $stayId === '' && empty($meals) && $imagePaths === [] && $videoUrl === '') {
                continue;
            }

            $row = [
                'day' => $i + 1,
                'title' => $title,
                'description' => $description,
            ];

            if ($stayId !== '' && $stayId !== null) {
                $row['stay_id'] = (int) $stayId;
            }

            if ($stayName !== '') {
                $row['stay_name'] = $stayName;
            }

            if ($meals !== []) {
                $row['meals'] = $meals;
            }

            if ($imagePaths !== []) {
                $row['image_paths'] = $imagePaths;
                $row['image_path'] = $imagePaths[0];
            }

            if ($videoUrl !== '') {
                $row['video_url'] = $videoUrl;
            }

            $out[] = $row;
        }

        return $out;
    }

    protected function persistDayImages(ImageUploader $uploader): void
    {
        $itinerary = $this->journey->itinerary ?? [];
        $changed = false;
        $directory = 'journeys/'.$this->journey->id.'/days';

        foreach ($itinerary as $i => $day) {
            if (empty($this->dayImageUploads[$i]) || ! is_array($this->dayImageUploads[$i])) {
                continue;
            }

            $paths = $this->normalizeDayImagePaths($day);

            foreach ($this->dayImageUploads[$i] as $upload) {
                if (! $upload) {
                    continue;
                }
                $paths[] = $uploader->store($upload, $directory);
            }

            $paths = array_values(array_unique(array_filter($paths)));
            $itinerary[$i]['image_paths'] = $paths;
            if ($paths !== []) {
                $itinerary[$i]['image_path'] = $paths[0];
            } else {
                unset($itinerary[$i]['image_path']);
            }
            $changed = true;
        }

        if ($changed) {
            $this->journey->update(['itinerary' => array_values($itinerary)]);
        }

        $this->dayImageUploads = [];
    }
}
