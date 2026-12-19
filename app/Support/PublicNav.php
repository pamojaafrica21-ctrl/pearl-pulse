<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Experience;
use App\Services\ImageUploader;
use App\Services\SettingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

class PublicNav
{
    public const CACHE_KEY = 'public_nav_shell_v11';

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget('public_nav_shell_v10');
        Cache::forget('public_nav_shell_v9');
        Cache::forget('public_nav_shell_v8');
        Cache::forget('public_nav_shell_v7');
        Cache::forget('public_nav_shell_v6');
        Cache::forget('public_nav_shell_v5');
        Cache::forget('public_nav_shell_v4');
        Cache::forget('public_nav_shell_v3');
        Cache::forget('public_nav_shell_v2');
        Cache::forget('public_nav_shell_v1');
    }

    /**
     * @return array<string, mixed>
     */
    public static function forLayout(SettingService $settings): array
    {
        $payload = Cache::remember(self::CACHE_KEY, 600, function () use ($settings) {
            $contact = $settings->contact();
            $phone = trim((string) ($contact['phone'] ?? ''));
            $email = trim((string) ($contact['email'] ?? ''));

            $social = $settings->social();
            $footerSocial = collect($social)
                ->only(['instagram', 'youtube', 'pinterest', 'linkedin'])
                ->filter(fn ($url) => filled($url))
                ->all();

            $images = app(ImageUploader::class);

            $countries = Country::query()
                ->published()
                ->orderBy('sort_order')
                ->with([
                    'destinations' => fn ($q) => $q->published()->orderBy('sort_order')->orderBy('name'),
                    'journeys' => fn ($q) => $q->published()->orderBy('journeys.sort_order'),
                ])
                ->get()
                ->map(function (Country $country) use ($images) {
                    return [
                        'id' => $country->id,
                        'name' => $country->name,
                        'slug' => $country->slug,
                        'subtitle' => $country->subtitle,
                        'teaser' => $country->teaser,
                        'image' => $images->thumbUrl($country->cover_path) ?: $images->url($country->cover_path),
                        'image_full' => $images->url($country->cover_path),
                        'destinations_url' => route('destinations.country', $country),
                        'journeys_url' => route('journeys.country', $country),
                        'destinations' => $country->destinations->take(10)->map(fn ($destination) => [
                            'id' => $destination->id,
                            'name' => $destination->name,
                            'teaser' => $destination->teaser,
                            'subtitle' => $destination->subtitle,
                            'url' => route('destinations.show', [$country, $destination]),
                            'image' => $images->thumbUrl($destination->cover_path) ?: $images->url($destination->cover_path),
                            'image_full' => $images->url($destination->cover_path),
                        ])->values()->all(),
                        'journeys' => $country->journeys->take(8)->map(fn ($journey) => [
                            'id' => $journey->id,
                            'name' => $journey->name,
                            'slug' => $journey->slug,
                            'teaser' => $journey->teaser,
                            'duration_label' => $journey->duration_label,
                            'image' => $images->thumbUrl($journey->cover_path) ?: $images->url($journey->cover_path),
                            'url' => route('journeys.show', $journey),
                        ])->values()->all(),
                    ];
                })
                ->values()
                ->all();

            $experiences = Experience::query()
                ->published()
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Experience $experience) => [
                    'id' => $experience->id,
                    'name' => $experience->name,
                    'slug' => $experience->slug,
                    'subtitle' => $experience->subtitle,
                    'teaser' => $experience->teaser,
                    'image' => $images->thumbUrl($experience->cover_path) ?: $images->url($experience->cover_path),
                    'image_full' => $images->url($experience->cover_path),
                    'url' => route('experiences.show', $experience),
                ])
                ->values()
                ->all();

            return [
                'siteContact' => $contact,
                'siteSocial' => $social,
                'footerSocial' => $footerSocial,
                'reviewLinks' => $settings->reviewLinks(),
                'footerBlurb' => $settings->get('footer_blurb', 'Private journeys through East Africa.'),
                'whatsappUrl' => $settings->whatsappUrl('Hello Pearl Pulse — I would like to plan a journey.'),
                'navCountries' => $countries,
                'navExperiences' => $experiences,
                'navPrimary' => [
                    [
                        'label' => 'Destinations',
                        'href' => route('destinations.index'),
                        'icon' => 'map',
                    ],
                    [
                        'label' => 'Journeys',
                        'href' => route('journeys.index'),
                        'icon' => 'compass',
                    ],
                    [
                        'label' => 'Experiences',
                        'href' => route('experiences.index'),
                        'icon' => 'binoculars',
                    ],
                ],
                'navAbout' => [
                    [
                        'label' => 'Our Story',
                        'href' => route('about'),
                        'icon' => 'book',
                    ],
                    [
                        'label' => 'Team',
                        'href' => route('our-people'),
                        'icon' => 'users',
                    ],
                    [
                        'label' => 'Guest Stories',
                        'href' => route('reviews.index'),
                        'icon' => 'quote',
                    ],
                ],
                'navForYou' => [
                    [
                        'label' => 'Journey Finder',
                        'href' => route('journeys.finder'),
                        'icon' => 'search',
                    ],
                    [
                        'label' => 'Selected Stays',
                        'href' => route('stays.index'),
                        'icon' => 'lodge',
                    ],
                    [
                        'label' => 'Giving Back',
                        'href' => route('travel-with-a-reason'),
                        'icon' => 'heart',
                    ],
                    [
                        'label' => 'True Pulse',
                        'href' => route('true-pulse'),
                        'icon' => 'camera',
                    ],
                ],
                'navPractical' => [
                    [
                        'label' => 'Visas & Health',
                        'href' => self::safeRoute('practical.visas-health', '/practical/visas-health'),
                        'icon' => 'passport',
                    ],
                    [
                        'label' => 'Best Time to Visit',
                        'href' => self::safeRoute('practical.best-time', '/practical/best-time'),
                        'icon' => 'sun',
                    ],
                    [
                        'label' => 'Packing List',
                        'href' => self::safeRoute('practical.packing', '/practical/packing-list'),
                        'icon' => 'backpack',
                    ],
                    [
                        'label' => 'How It Works',
                        'href' => route('how-it-works'),
                        'icon' => 'steps',
                    ],
                    [
                        'label' => 'FAQs',
                        'href' => route('faqs.index'),
                        'icon' => 'help',
                    ],
                ],
                'navContact' => array_values(array_filter([
                    [
                        'label' => 'Speak to a specialist',
                        'href' => route('contact'),
                        'icon' => 'chat',
                    ],
                    [
                        'label' => 'Send an Inquiry',
                        'href' => route('plan'),
                        'icon' => 'pen',
                    ],
                    [
                        'label' => 'Book a consultation',
                        'href' => self::safeRoute('contact.consultation', '/contact/consultation'),
                        'icon' => 'calendar',
                    ],
                    $phone !== '' ? [
                        'label' => 'Call Us Now',
                        'href' => 'tel:'.preg_replace('/\s+/', '', $phone),
                        'icon' => 'phone',
                        'external' => false,
                    ] : null,
                    $email !== '' ? [
                        'label' => 'Email Us',
                        'href' => 'mailto:'.$email,
                        'icon' => 'mail',
                        'external' => false,
                    ] : null,
                ])),
            ];
        });

        $payload['navPrimary'] = $payload['navPrimary'] ?? [];
        $payload['navAbout'] = $payload['navAbout'] ?? [];
        $payload['navForYou'] = $payload['navForYou'] ?? [];
        $payload['navPractical'] = $payload['navPractical'] ?? [];
        $payload['navContact'] = $payload['navContact'] ?? [];
        $payload['footerSocial'] = $payload['footerSocial'] ?? [];

        $payload['navCountries'] = collect($payload['navCountries'] ?? []);
        $payload['navExperiences'] = collect($payload['navExperiences'] ?? []);
        $payload['navAboutItems'] = $payload['navAbout'];

        return $payload;
    }

    protected static function safeRoute(string $name, string $fallback): string
    {
        return Route::has($name) ? route($name) : url($fallback);
    }
}
