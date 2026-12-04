<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Experience;
use App\Models\Journey;
use App\Models\Stay;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JourneyController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->string('type')->toString();
        $filters = [
            'country' => $request->string('country')->toString(),
            'duration' => $request->string('duration')->toString(),
            'experience' => $request->string('experience')->toString(),
            'season' => $request->string('season')->toString(),
            'pace' => $request->string('pace')->toString(),
        ];

        $durationBuckets = [
            'short' => ['label' => 'Up to 5 days', 'min' => null, 'max' => 5],
            'medium' => ['label' => '6 to 8 days', 'min' => 6, 'max' => 8],
            'long' => ['label' => '9 days or more', 'min' => 9, 'max' => null],
        ];

        $journeys = Journey::query()
            ->published()
            ->with(['countries', 'destinations'])
            ->when($type === 'signature', fn ($q) => $q->where('is_signature', true))
            ->when($type === 'multi', fn ($q) => $q->where('is_multi_country', true))
            ->when($filters['country'] !== '', fn ($q) => $q->whereHas('countries', fn ($c) => $c->where('countries.slug', $filters['country'])))
            ->when($filters['experience'] !== '', fn ($q) => $q->whereHas('experiences', fn ($e) => $e->where('experiences.slug', $filters['experience'])))
            ->when($filters['pace'] !== '', fn ($q) => $q->where('pace', $filters['pace']))
            ->when(isset($durationBuckets[$filters['duration']]), function ($q) use ($durationBuckets, $filters) {
                $bucket = $durationBuckets[$filters['duration']];
                $q->when($bucket['min'] !== null, fn ($qq) => $qq->where('days', '>=', $bucket['min']))
                    ->when($bucket['max'] !== null, fn ($qq) => $qq->where('days', '<=', $bucket['max']));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($filters['season'] !== '') {
            $journeys = $journeys
                ->filter(fn (Journey $journey) => in_array($filters['season'], (array) $journey->season_tags, true))
                ->values();
        }

        $published = Journey::query()->published();

        return view('public.journeys.index', [
            'journeys' => $journeys,
            'countries' => Country::query()->published()->orderBy('sort_order')->get(),
            'experiences' => Experience::query()->published()->orderBy('sort_order')->get(),
            'seasons' => (clone $published)->pluck('season_tags')->flatten()->filter()->unique()->values(),
            'paces' => (clone $published)->whereNotNull('pace')->distinct()->orderBy('pace')->pluck('pace'),
            'durationBuckets' => $durationBuckets,
            'filters' => $filters,
            'type' => $type,
            'mapStops' => $journeys->map(fn (Journey $journey) => [
                'name' => $journey->name,
                'url' => route('journeys.show', $journey),
                'stops' => collect($journey->routeStops())
                    ->filter(fn ($s) => $s['lat'] !== null && $s['lng'] !== null)
                    ->values()
                    ->all(),
            ])->filter(fn ($item) => $item['stops'] !== [])->values(),
            'heading' => match ($type) {
                'signature' => 'Signature journeys',
                'multi' => 'Multi-country journeys',
                default => 'Sample itineraries',
            },
        ]);
    }

    public function finder(): View
    {
        return view('public.journeys.finder');
    }

    public function country(Country $country): View
    {
        abort_unless($country->isPublished(), 404);

        $journeys = $country->journeys()->published()->with('countries')->orderBy('sort_order')->get();

        return view('public.journeys.country', [
            'country' => $country,
            'journeys' => $journeys,
        ]);
    }

    public function show(Journey $journey): View
    {
        abort_unless($journey->isPublished(), 404);

        $journey->load(['countries', 'images', 'stays']);

        $itineraryStayIds = $journey->itineraryStayIds();
        $itineraryStays = $itineraryStayIds === []
            ? collect()
            : Stay::query()
                ->published()
                ->whereIn('id', $itineraryStayIds)
                ->get()
                ->keyBy('id');

        return view('public.journeys.show', [
            'journey' => $journey,
            'itineraryStays' => $itineraryStays,
        ]);
    }
}
