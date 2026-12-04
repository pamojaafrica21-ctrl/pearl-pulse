<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Experience;
use App\Models\Faq;
use App\Models\Journey;
use App\Models\Review;
use App\Models\Specialist;
use App\Models\Stay;
use App\Models\TeamMember;
use App\Services\PlatformReviewService;
use App\Services\SettingService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(SettingService $settings, PlatformReviewService $platformReviews): View
    {
        $countries = Country::query()
            ->published()
            ->with(['destinations' => fn ($q) => $q->published()->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')])
            ->orderBy('sort_order')
            ->get();

        $countryOrder = ['uganda', 'kenya', 'tanzania', 'rwanda'];
        $orderedCountries = collect($countryOrder)
            ->map(fn (string $slug) => $countries->firstWhere('slug', $slug))
            ->filter()
            ->concat($countries->reject(fn (Country $country) => in_array($country->slug, $countryOrder, true)))
            ->values();

        $destinationPanels = $orderedCountries
            ->map(function (Country $country) {
                $items = $country->destinations->take(4)->map(fn ($destination) => [
                    'href' => route('destinations.show', [$country, $destination]),
                    'image' => $destination->coverUrl() ?: $country->coverUrl(),
                    'thumb' => $destination->coverThumbUrl()
                        ?: $country->coverThumbUrl()
                        ?: $destination->coverUrl()
                        ?: $country->coverUrl(),
                    'kicker' => $country->name,
                    'title' => $destination->name,
                    'meta' => $destination->region ?: $destination->duration,
                    'teaser' => $destination->teaser,
                ])->values();

                if ($items->isEmpty()) {
                    return null;
                }

                return [
                    'key' => $country->slug,
                    'label' => $country->name,
                    'image' => $country->coverUrl() ?: $items->first()['image'],
                    'href' => route('destinations.country', $country),
                    'explore' => 'Explore '.$country->name,
                    'items' => $items,
                ];
            })
            ->filter()
            ->values();

        $multiJourneys = Journey::query()
            ->published()
            ->where('is_multi_country', true)
            ->with('countries')
            ->orderBy('sort_order')
            ->take(3)
            ->get();

        if ($multiJourneys->isNotEmpty()) {
            $destinationPanels->push([
                'key' => 'multi',
                'label' => 'Around East Africa',
                'image' => $multiJourneys->first()?->coverUrl(),
                'href' => route('journeys.index', ['type' => 'multi']),
                'explore' => 'Explore multi-country',
                'items' => $multiJourneys->map(fn (Journey $journey) => [
                    'href' => route('journeys.show', $journey),
                    'image' => $journey->coverUrl(),
                    'thumb' => $journey->coverThumbUrl() ?: $journey->coverUrl(),
                    'kicker' => $journey->countries->pluck('name')->filter()->join(' · ') ?: 'Multi-country',
                    'title' => $journey->name,
                    'meta' => $journey->duration_label,
                    'teaser' => $journey->teaser,
                ])->values(),
            ]);
        }

        $journeys = Journey::query()
            ->published()
            ->signature()
            ->with(['countries', 'destinations'])
            ->orderBy('sort_order')
            ->take(6)
            ->get();

        if ($journeys->isEmpty()) {
            $journeys = Journey::query()->published()->with(['countries', 'destinations'])->orderBy('sort_order')->take(6)->get();
        }

        $reasonImage = $settings->get('home_reason_image')
            ?: Country::query()->published()->where('slug', 'uganda')->value('cover_path');

        $reasonImageUrl = null;
        if (is_string($reasonImage) && $reasonImage !== '') {
            $reasonImageUrl = str_starts_with($reasonImage, 'http')
                ? $reasonImage
                : asset('storage/'.$reasonImage);
        }
        if (! $reasonImageUrl) {
            $reasonImageUrl = Country::query()->published()->where('slug', 'uganda')->first()?->coverUrl()
                ?: $countries->first()?->coverUrl();
        }

        $whyImage = $settings->get('home_why_image');
        $whyImageUrl = null;
        if (is_string($whyImage) && $whyImage !== '') {
            $whyImageUrl = str_starts_with($whyImage, 'http')
                ? $whyImage
                : asset('storage/'.$whyImage);
        }
        if (! $whyImageUrl) {
            $whyImageUrl = $countries->firstWhere('slug', 'tanzania')?->coverUrl()
                ?: $countries->first()?->coverUrl();
        }

        $introImage = $settings->get('home_intro_image');
        $introImageUrl = null;
        if (is_string($introImage) && $introImage !== '') {
            $introImageUrl = str_starts_with($introImage, 'http')
                ? $introImage
                : asset('storage/'.$introImage);
        }
        if (! $introImageUrl) {
            $introImageUrl = $countries->firstWhere('slug', 'uganda')?->coverUrl()
                ?: $countries->first()?->coverUrl();
        }

        $trustItems = $settings->listItems('home_trust_items', 6);
        if ($trustItems === []) {
            $trustItems = [
                ['title' => 'Gorilla trekking'],
                ['title' => 'The Great Migration'],
                ['title' => 'Iconic experiences across Kenya, Tanzania & Uganda'],
            ];
        }

        return view('public.home', [
            'heroSlides' => $settings->heroSlides(),
            'heroEyebrow' => $settings->get('home_hero_eyebrow', 'Uganda-based specialists'),
            'whyTileImages' => $orderedCountries->map(fn (Country $c) => $c->coverThumbUrl() ?: $c->coverUrl())->filter()->values(),
            'trustItems' => $trustItems,
            'homeIntroEyebrow' => $settings->get('home_intro_eyebrow', 'Africa, deeply personal'),
            'homeIntroHeading' => $settings->get('home_intro_heading', 'Local specialists who design journeys around you, not a catalogue.'),
            'homeIntroBody' => $settings->get('home_intro_body', "Pearl Pulse is a Uganda-based safari company. We design private journeys across Uganda, Rwanda, Kenya, and Tanzania — shaped around how you want to experience Africa, not a fixed catalogue."),
            'homeIntroImage' => $introImageUrl,
            'homePillars' => $settings->listItems('home_pillars', 6),
            'destinationsEyebrow' => $settings->get('home_destinations_eyebrow', 'Destinations'),
            'destinationsHeading' => $settings->get('home_destinations_heading', 'Where do you want to go?'),
            'destinationsIntro' => $settings->get('home_destinations_intro', 'Uganda is home. Rwanda, Kenya, and Tanzania complete the map — parks, seasons, and journeys shaped around how you want to travel.'),
            'experiencesEyebrow' => $settings->get('home_experiences_eyebrow', 'Experiences'),
            'experiencesHeading' => $settings->get('home_experiences_heading', 'What kind of trip are you looking for?'),
            'experiencesIntro' => $settings->get('home_experiences_intro', 'Wildlife spectacles, wilderness retreats, cultural immersions, birding and photography — each with its own pace and places.'),
            'specialistsEyebrow' => $settings->get('home_specialists_eyebrow', 'Specialist journeys'),
            'specialistsHeading' => $settings->get('home_specialists_heading', 'Travel shaped around how you want to feel'),
            'specialistsIntro' => $settings->get('home_specialists_intro', 'Family, honeymoon, photography, and wellness — private chapters designed with intent.'),
            'featuredEyebrow' => $settings->get('featured_eyebrow', 'Journeys worth taking'),
            'featuredHeading' => $settings->get('featured_heading', 'Signature journeys'),
            'featuredIntro' => $settings->get('featured_intro', 'Three starting points. Open a journey for the full day-by-day — or tell us how you want it rewritten.'),
            'homeCtaHeading' => $settings->get('home_cta_heading', 'Not sure where to begin?'),
            'homeCtaText' => $settings->get('home_cta_text', 'Use the Journey Finder, write to us, or message on WhatsApp — we will meet you where you are.'),
            'homeCtaButton' => $settings->get('home_cta_button', 'Plan your journey'),
            'countries' => $orderedCountries,
            'destinationPanels' => $destinationPanels,
            'journeys' => $journeys,
            'experiences' => Experience::query()->published()->orderBy('sort_order')->get(),
            'specialists' => Specialist::query()->published()->orderBy('sort_order')->get(),
            'specialistsBg' => asset('storage/seed/specialist-section-bg.jpg'),
            'team' => TeamMember::query()->published()->orderBy('sort_order')->take(3)->get(),
            'stays' => Stay::query()->published()->with('destination.country')->orderBy('sort_order')->get(),
            'stayCountries' => Stay::query()
                ->published()
                ->with('destination.country')
                ->orderBy('sort_order')
                ->get()
                ->map(function (Stay $stay) {
                    $country = $stay->destination?->country;
                    if (! $country) {
                        return null;
                    }

                    return [
                        'key' => $country->slug,
                        'name' => $country->name,
                        'teaser' => $stay->teaser ?: ($country->teaser ?: null),
                        'image' => $stay->coverThumbUrl() ?: $stay->coverUrl() ?: $country->coverUrl(),
                        'href' => route('stays.index', ['country' => $country->slug]),
                    ];
                })
                ->filter()
                ->unique('key')
                ->values()
                ->take(4),
            'reviews' => Review::query()->published()->with('journey')->orderBy('sort_order')->take(3)->get(),
            'faqs' => Faq::query()
                ->published()
                ->where('group', 'site')
                ->whereNull('faqable_id')
                ->orderBy('sort_order')
                ->take(5)
                ->get(),
            'reasonImage' => $reasonImageUrl,
            'whyImage' => $whyImageUrl,
            'whatsappUrl' => $settings->whatsappUrl('Hello Pearl Pulse — I would like to plan a journey.'),
            'reviewLinks' => $settings->reviewLinks(),
            'platformReviews' => $platformReviews->summary(),
        ]);
    }
}
