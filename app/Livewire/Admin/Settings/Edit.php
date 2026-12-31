<?php

namespace App\Livewire\Admin\Settings;

use App\Services\ImageUploader;
use App\Services\InstagramGraphService;
use App\Services\SettingService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class Edit extends Component
{
    use WithFileUploads;

    public string $hero_headline = '';

    public string $hero_tagline = '';

    public string $hero_kicker = '';

    public string $contact_whatsapp = '';

    public string $hero_video_url = '';

    public string $hero_video_source = 'url';

    public ?string $currentHeroVideoPath = null;

    public $hero_video = null;

    public bool $removeHeroVideoFile = false;

    public string $home_intro_eyebrow = '';

    public string $home_intro_heading = '';

    public string $home_intro_body = '';

    public array $home_pillars = [];

    public string $featured_eyebrow = '';

    public string $featured_heading = '';

    public string $featured_intro = '';

    public string $home_cta_heading = '';

    public string $home_cta_text = '';

    public string $home_cta_button = '';

    public string $destinations_eyebrow = '';

    public string $destinations_heading = '';

    public string $destinations_intro = '';

    public string $destinations_note_heading = '';

    public string $destinations_note_body = '';

    public string $destinations_cta_heading = '';

    public string $destinations_cta_text = '';

    public string $about_eyebrow = '';

    public string $about_title = '';

    public string $about_lead = '';

    public string $about_content = '';

    public array $about_values = [];

    public string $about_approach_heading = '';

    public string $about_approach_body = '';

    public string $about_cta_heading = '';

    public string $about_cta_text = '';

    public string $reason_eyebrow = '';

    public string $reason_title = '';

    public string $reason_lead = '';

    public string $reason_intro = '';

    public array $reason_pillars = [];

    public array $reason_partners = [];

    public string $reason_cta_heading = '';

    public string $reason_cta_text = '';

    public string $footer_blurb = '';

    public string $contact_address = '';

    public string $contact_phone = '';

    public string $contact_email = '';

    public string $contact_map_embed = '';

    public string $admin_email = '';

    public string $social_instagram = '';

    public string $instagram_user_id = '';

    public string $instagram_access_token = '';

    public string $instagram_hashtag = '';

    public string $social_facebook = '';

    public string $social_youtube = '';

    public string $social_tiktok = '';

    public string $social_linkedin = '';

    public string $social_twitter = '';

    public string $social_pinterest = '';

    public string $social_rednote = '';

    public string $review_google_url = '';

    public string $review_tripadvisor_url = '';

    public string $review_google_place_id = '';

    public string $review_google_api_key = '';

    public string $review_tripadvisor_location_id = '';

    public string $review_tripadvisor_api_key = '';

    public string $home_destinations_eyebrow = '';

    public string $home_destinations_heading = '';

    public string $home_destinations_intro = '';

    public string $home_experiences_eyebrow = '';

    public string $home_experiences_heading = '';

    public string $home_experiences_intro = '';

    /** @var list<array{label: string, headline: string, tagline: string, video_url: string, video_path: string, video_source: string}> */
    public array $hero_slides = [];

    /** @var array<int, mixed> */
    public array $hero_slide_videos = [];

    /** @var array<int, bool> */
    public array $hero_slide_remove_videos = [];

    public $hero_image;

    public ?string $currentHeroPath = null;

    public $home_intro_image;

    public ?string $currentIntroImagePath = null;

    public function mount(SettingService $settings): void
    {
        $this->hero_headline = (string) $settings->get('hero_headline', '');
        $this->hero_tagline = (string) $settings->get('hero_tagline', '');
        $this->hero_kicker = (string) $settings->get('hero_kicker', '');
        $this->hero_video_url = (string) $settings->get('hero_video_url', '');
        $this->currentHeroVideoPath = $settings->get('hero_video_path') ?: null;
        $this->hero_video_source = $this->normalizeVideoSource(
            (string) $settings->get('hero_video_source', ''),
            $this->currentHeroVideoPath,
            $this->hero_video_url
        );
        $this->hero_slides = $this->decodeHeroSlides($settings->get('hero_slides'));
        $this->hero_slide_videos = [null, null, null, null];
        $this->hero_slide_remove_videos = [false, false, false, false];
        $this->home_intro_eyebrow = (string) $settings->get('home_intro_eyebrow', '');
        $this->home_intro_heading = (string) $settings->get('home_intro_heading', '');
        $this->home_intro_body = (string) $settings->get('home_intro_body', '');
        $this->currentIntroImagePath = $settings->get('home_intro_image') ?: null;
        $this->home_pillars = $this->decodeList($settings->get('home_pillars'), 5);
        $this->home_destinations_eyebrow = (string) $settings->get('home_destinations_eyebrow', 'Destinations');
        $this->home_destinations_heading = (string) $settings->get('home_destinations_heading', 'Where do you want to go?');
        $this->home_destinations_intro = (string) $settings->get('home_destinations_intro', '');
        $this->home_experiences_eyebrow = (string) $settings->get('home_experiences_eyebrow', 'Experiences');
        $this->home_experiences_heading = (string) $settings->get('home_experiences_heading', 'What kind of trip are you looking for?');
        $this->home_experiences_intro = (string) $settings->get('home_experiences_intro', '');
        $this->featured_eyebrow = (string) $settings->get('featured_eyebrow', 'Featured journeys');
        $this->featured_heading = (string) $settings->get('featured_heading', 'Destinations worth the voyage');
        $this->featured_intro = (string) $settings->get('featured_intro', '');
        $this->home_cta_heading = (string) $settings->get('home_cta_heading', '');
        $this->home_cta_text = (string) $settings->get('home_cta_text', '');
        $this->home_cta_button = (string) $settings->get('home_cta_button', 'Plan your journey');
        $this->destinations_eyebrow = (string) $settings->get('destinations_eyebrow', 'East Africa');
        $this->destinations_heading = (string) $settings->get('destinations_heading', 'Destinations');
        $this->destinations_intro = (string) $settings->get('destinations_intro', '');
        $this->destinations_note_heading = (string) $settings->get('destinations_note_heading', '');
        $this->destinations_note_body = (string) $settings->get('destinations_note_body', '');
        $this->destinations_cta_heading = (string) $settings->get('destinations_cta_heading', '');
        $this->destinations_cta_text = (string) $settings->get('destinations_cta_text', '');
        $this->about_eyebrow = (string) $settings->get('about_eyebrow', 'Our story');
        $this->about_title = (string) $settings->get('about_title', 'About Pearl Pulse Safaris');
        $this->about_lead = (string) $settings->get('about_lead', '');
        $this->about_content = (string) $settings->get('about_content', '');
        $this->about_values = $this->decodeList($settings->get('about_values'), 3);
        $this->about_approach_heading = (string) $settings->get('about_approach_heading', '');
        $this->about_approach_body = (string) $settings->get('about_approach_body', '');
        $this->about_cta_heading = (string) $settings->get('about_cta_heading', '');
        $this->about_cta_text = (string) $settings->get('about_cta_text', '');
        $this->reason_eyebrow = (string) $settings->get('reason_eyebrow', '');
        $this->reason_title = (string) $settings->get('reason_title', '');
        $this->reason_lead = (string) $settings->get('reason_lead', '');
        $this->reason_intro = (string) $settings->get('reason_intro', '');
        $this->reason_pillars = $this->decodeList($settings->get('reason_pillars'), 4);
        $this->reason_partners = $this->decodeList($settings->get('reason_partners'), 4);
        $this->reason_cta_heading = (string) $settings->get('reason_cta_heading', '');
        $this->reason_cta_text = (string) $settings->get('reason_cta_text', '');
        $this->footer_blurb = (string) $settings->get('footer_blurb', '');
        $this->contact_address = (string) $settings->get('contact_address', '');
        $this->contact_phone = (string) $settings->get('contact_phone', '');
        $this->contact_whatsapp = (string) $settings->get('contact_whatsapp', '');
        $this->contact_email = (string) $settings->get('contact_email', '');
        $this->contact_map_embed = (string) $settings->get('contact_map_embed', '');
        $this->admin_email = (string) $settings->get('admin_email', '');
        $this->social_instagram = (string) $settings->get('social_instagram', '');
        $this->instagram_user_id = (string) $settings->get('instagram_user_id', '');
        $this->instagram_access_token = (string) $settings->get('instagram_access_token', '');
        $this->instagram_hashtag = (string) $settings->get('instagram_hashtag', '#PearlPulseSafaris');
        $this->social_facebook = (string) $settings->get('social_facebook', '');
        $this->social_youtube = (string) $settings->get('social_youtube', '');
        $this->social_tiktok = (string) $settings->get('social_tiktok', '');
        $this->social_linkedin = (string) $settings->get('social_linkedin', '');
        $this->social_twitter = (string) $settings->get('social_twitter', '');
        $this->social_pinterest = (string) $settings->get('social_pinterest', '');
        $this->social_rednote = (string) $settings->get('social_rednote', '');
        $this->review_google_url = (string) $settings->get('review_google_url', '');
        $this->review_tripadvisor_url = (string) $settings->get('review_tripadvisor_url', '');
        $this->review_google_place_id = (string) $settings->get('review_google_place_id', '');
        $this->review_google_api_key = (string) $settings->get('review_google_api_key', '');
        $this->review_tripadvisor_location_id = (string) $settings->get('review_tripadvisor_location_id', '');
        $this->review_tripadvisor_api_key = (string) $settings->get('review_tripadvisor_api_key', '');
        $this->currentHeroPath = $settings->get('hero_image');
    }

    protected function decodeHeroSlides(mixed $value): array
    {
        $items = [];

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        } elseif (is_array($value)) {
            $items = $value;
        }

        $normalized = [];
        for ($i = 0; $i < 4; $i++) {
            $videoUrl = (string) ($items[$i]['video_url'] ?? '');
            $videoPath = (string) ($items[$i]['video_path'] ?? '');
            $normalized[] = [
                'label' => (string) ($items[$i]['label'] ?? ''),
                'headline' => (string) ($items[$i]['headline'] ?? ''),
                'tagline' => (string) ($items[$i]['tagline'] ?? ''),
                'video_url' => $videoUrl,
                'video_path' => $videoPath,
                'video_source' => $this->normalizeVideoSource(
                    (string) ($items[$i]['video_source'] ?? ''),
                    $videoPath !== '' ? $videoPath : null,
                    $videoUrl
                ),
            ];
        }

        return $normalized;
    }

    protected function normalizeVideoSource(string $source, ?string $path, string $url): string
    {
        if (in_array($source, ['upload', 'url'], true)) {
            return $source;
        }

        return filled($path) ? 'upload' : 'url';
    }

    protected function decodeList(mixed $value, int $count): array
    {
        $items = [];

        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        } elseif (is_array($value)) {
            $items = $value;
        }

        $normalized = [];
        for ($i = 0; $i < $count; $i++) {
            $normalized[] = [
                'title' => (string) ($items[$i]['title'] ?? ''),
                'text' => (string) ($items[$i]['text'] ?? ''),
            ];
        }

        return $normalized;
    }

    protected function rules(): array
    {
        return [
            'hero_headline' => ['nullable', 'string', 'max:255'],
            'hero_tagline' => ['nullable', 'string', 'max:255'],
            'hero_kicker' => ['nullable', 'string', 'max:180'],
            'contact_whatsapp' => ['nullable', 'string', 'max:60'],
            'hero_video_url' => ['nullable', 'url', 'max:500'],
            'hero_video_source' => ['required', 'in:upload,url'],
            'hero_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:204800'],
            'removeHeroVideoFile' => ['boolean'],
            'hero_slides' => ['array'],
            'hero_slides.*.label' => ['nullable', 'string', 'max:120'],
            'hero_slides.*.headline' => ['nullable', 'string', 'max:255'],
            'hero_slides.*.tagline' => ['nullable', 'string', 'max:500'],
            'hero_slides.*.video_url' => ['nullable', 'url', 'max:500'],
            'hero_slides.*.video_path' => ['nullable', 'string', 'max:500'],
            'hero_slides.*.video_source' => ['required', 'in:upload,url'],
            'hero_slide_videos' => ['array'],
            'hero_slide_videos.*' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:204800'],
            'hero_slide_remove_videos' => ['array'],
            'hero_slide_remove_videos.*' => ['boolean'],
            'home_intro_eyebrow' => ['nullable', 'string', 'max:120'],
            'home_intro_heading' => ['nullable', 'string', 'max:180'],
            'home_intro_body' => ['nullable', 'string', 'max:2000'],
            'home_pillars' => ['array'],
            'home_pillars.*.title' => ['nullable', 'string', 'max:120'],
            'home_pillars.*.text' => ['nullable', 'string', 'max:500'],
            'home_destinations_eyebrow' => ['nullable', 'string', 'max:120'],
            'home_destinations_heading' => ['nullable', 'string', 'max:180'],
            'home_destinations_intro' => ['nullable', 'string', 'max:500'],
            'home_experiences_eyebrow' => ['nullable', 'string', 'max:120'],
            'home_experiences_heading' => ['nullable', 'string', 'max:180'],
            'home_experiences_intro' => ['nullable', 'string', 'max:500'],
            'featured_eyebrow' => ['nullable', 'string', 'max:120'],
            'featured_heading' => ['nullable', 'string', 'max:180'],
            'featured_intro' => ['nullable', 'string', 'max:500'],
            'home_cta_heading' => ['nullable', 'string', 'max:180'],
            'home_cta_text' => ['nullable', 'string', 'max:500'],
            'home_cta_button' => ['nullable', 'string', 'max:80'],
            'destinations_eyebrow' => ['nullable', 'string', 'max:120'],
            'destinations_heading' => ['nullable', 'string', 'max:180'],
            'destinations_intro' => ['nullable', 'string', 'max:500'],
            'destinations_note_heading' => ['nullable', 'string', 'max:180'],
            'destinations_note_body' => ['nullable', 'string', 'max:2000'],
            'destinations_cta_heading' => ['nullable', 'string', 'max:180'],
            'destinations_cta_text' => ['nullable', 'string', 'max:500'],
            'about_eyebrow' => ['nullable', 'string', 'max:120'],
            'about_title' => ['nullable', 'string', 'max:180'],
            'about_lead' => ['nullable', 'string', 'max:500'],
            'about_content' => ['nullable', 'string'],
            'about_values' => ['array'],
            'about_values.*.title' => ['nullable', 'string', 'max:120'],
            'about_values.*.text' => ['nullable', 'string', 'max:500'],
            'about_approach_heading' => ['nullable', 'string', 'max:180'],
            'about_approach_body' => ['nullable', 'string', 'max:2000'],
            'about_cta_heading' => ['nullable', 'string', 'max:180'],
            'about_cta_text' => ['nullable', 'string', 'max:500'],
            'reason_eyebrow' => ['nullable', 'string', 'max:120'],
            'reason_title' => ['nullable', 'string', 'max:180'],
            'reason_lead' => ['nullable', 'string', 'max:500'],
            'reason_intro' => ['nullable', 'string', 'max:5000'],
            'reason_pillars' => ['array'],
            'reason_pillars.*.title' => ['nullable', 'string', 'max:120'],
            'reason_pillars.*.text' => ['nullable', 'string', 'max:500'],
            'reason_partners' => ['array'],
            'reason_partners.*.title' => ['nullable', 'string', 'max:120'],
            'reason_partners.*.text' => ['nullable', 'string', 'max:500'],
            'reason_cta_heading' => ['nullable', 'string', 'max:180'],
            'reason_cta_text' => ['nullable', 'string', 'max:500'],
            'footer_blurb' => ['nullable', 'string', 'max:500'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_map_embed' => ['nullable', 'url', 'max:2000'],
            'admin_email' => ['nullable', 'email', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:500'],
            'instagram_user_id' => ['nullable', 'string', 'max:64'],
            'instagram_access_token' => ['nullable', 'string', 'max:2000'],
            'instagram_hashtag' => ['nullable', 'string', 'max:80'],
            'social_facebook' => ['nullable', 'url', 'max:500'],
            'social_youtube' => ['nullable', 'url', 'max:500'],
            'social_tiktok' => ['nullable', 'url', 'max:500'],
            'social_linkedin' => ['nullable', 'url', 'max:500'],
            'social_twitter' => ['nullable', 'url', 'max:500'],
            'social_pinterest' => ['nullable', 'url', 'max:500'],
            'social_rednote' => ['nullable', 'url', 'max:500'],
            'review_google_url' => ['nullable', 'url', 'max:2000'],
            'review_tripadvisor_url' => ['nullable', 'url', 'max:2000'],
            'review_google_place_id' => ['nullable', 'string', 'max:255'],
            'review_google_api_key' => ['nullable', 'string', 'max:500'],
            'review_tripadvisor_location_id' => ['nullable', 'string', 'max:255'],
            'review_tripadvisor_api_key' => ['nullable', 'string', 'max:500'],
            'hero_image' => ['nullable', 'image', 'max:20480'],
            'home_intro_image' => ['nullable', 'image', 'max:20480'],
        ];
    }

    public function save(SettingService $settings, ImageUploader $uploader, \App\Services\VideoUploader $videos): void
    {
        $this->validate();

        if ($this->hero_image) {
            $uploader->delete($this->currentHeroPath);
            $this->currentHeroPath = $uploader->store($this->hero_image, 'site');
            $settings->set('hero_image', $this->currentHeroPath);
            $this->hero_image = null;
        }

        if ($this->home_intro_image) {
            $uploader->delete($this->currentIntroImagePath);
            $this->currentIntroImagePath = $uploader->store($this->home_intro_image, 'site');
            $settings->set('home_intro_image', $this->currentIntroImagePath);
            $this->home_intro_image = null;
        }

        if ($this->removeHeroVideoFile && $this->currentHeroVideoPath) {
            $videos->delete($this->currentHeroVideoPath);
            $this->currentHeroVideoPath = null;
            $this->removeHeroVideoFile = false;
        }

        if ($this->hero_video) {
            $videos->delete($this->currentHeroVideoPath);
            $this->currentHeroVideoPath = $videos->store($this->hero_video, 'site/hero');
            $this->hero_video = null;
            $this->hero_video_source = 'upload';
        }

        $settings->set('hero_video_path', $this->currentHeroVideoPath ?? '');
        $settings->set('hero_video_source', $this->hero_video_source);

        $map = [
            'hero_headline', 'hero_tagline', 'hero_kicker', 'hero_video_url',
            'home_intro_eyebrow', 'home_intro_heading', 'home_intro_body',
            'home_destinations_eyebrow', 'home_destinations_heading', 'home_destinations_intro',
            'home_experiences_eyebrow', 'home_experiences_heading', 'home_experiences_intro',
            'featured_eyebrow', 'featured_heading', 'featured_intro',
            'home_cta_heading', 'home_cta_text', 'home_cta_button',
            'destinations_eyebrow', 'destinations_heading', 'destinations_intro',
            'destinations_note_heading', 'destinations_note_body',
            'destinations_cta_heading', 'destinations_cta_text',
            'about_eyebrow', 'about_title', 'about_lead', 'about_content',
            'about_approach_heading', 'about_approach_body',
            'about_cta_heading', 'about_cta_text',
            'reason_eyebrow', 'reason_title', 'reason_lead', 'reason_intro',
            'reason_cta_heading', 'reason_cta_text',
            'footer_blurb',
            'contact_address', 'contact_phone', 'contact_whatsapp', 'contact_email', 'contact_map_embed', 'admin_email',
            'social_instagram', 'instagram_user_id', 'instagram_access_token', 'instagram_hashtag',
            'social_facebook', 'social_youtube', 'social_tiktok',
            'social_linkedin', 'social_twitter', 'social_pinterest', 'social_rednote',
            'review_google_url', 'review_tripadvisor_url',
            'review_google_place_id', 'review_google_api_key',
            'review_tripadvisor_location_id', 'review_tripadvisor_api_key',
        ];

        foreach ($map as $key) {
            $settings->set($key, $this->{$key});
        }

        $slides = [];
        foreach ($this->hero_slides as $index => $slide) {
            $videoPath = (string) ($slide['video_path'] ?? '');

            if (! empty($this->hero_slide_remove_videos[$index]) && $videoPath !== '') {
                $videos->delete($videoPath);
                $videoPath = '';
            }

            if (! empty($this->hero_slide_videos[$index])) {
                $videos->delete($videoPath !== '' ? $videoPath : null);
                $videoPath = $videos->store($this->hero_slide_videos[$index], 'site/hero/'.$index);
                $slide['video_source'] = 'upload';
            }

            $slides[] = [
                'label' => (string) ($slide['label'] ?? ''),
                'headline' => (string) ($slide['headline'] ?? ''),
                'tagline' => (string) ($slide['tagline'] ?? ''),
                'video_url' => (string) ($slide['video_url'] ?? ''),
                'video_path' => $videoPath,
                'video_source' => $this->normalizeVideoSource(
                    (string) ($slide['video_source'] ?? ''),
                    $videoPath !== '' ? $videoPath : null,
                    (string) ($slide['video_url'] ?? '')
                ),
            ];
        }

        $this->hero_slides = $slides;
        $this->hero_slide_videos = [null, null, null, null];
        $this->hero_slide_remove_videos = [false, false, false, false];

        $settings->set('home_pillars', json_encode(array_values($this->home_pillars)));
        $settings->set('about_values', json_encode(array_values($this->about_values)));
        $settings->set('reason_pillars', json_encode(array_values($this->reason_pillars)));
        $settings->set('reason_partners', json_encode(array_values($this->reason_partners)));
        $settings->set('hero_slides', json_encode(array_values($slides)));

        session()->flash('status', 'Settings saved.');
    }

    public function syncInstagram(SettingService $settings, InstagramGraphService $instagram): void
    {
        $settings->set('instagram_user_id', $this->instagram_user_id);
        $settings->set('instagram_access_token', $this->instagram_access_token);
        $settings->set('instagram_hashtag', $this->instagram_hashtag !== '' ? $this->instagram_hashtag : '#PearlPulseSafaris');

        try {
            $result = $instagram->sync(50);
        } catch (Throwable $e) {
            session()->flash('status', $e->getMessage());

            return;
        }

        session()->flash('status', sprintf(
            'Instagram synced: %d posts, %d comments.',
            $result['synced'],
            $result['comments']
        ));
    }

    public function removeHero(SettingService $settings, ImageUploader $uploader): void
    {
        $uploader->delete($this->currentHeroPath);
        $settings->set('hero_image', '');
        $this->currentHeroPath = null;
    }

    public function removeIntroImage(SettingService $settings, ImageUploader $uploader): void
    {
        $uploader->delete($this->currentIntroImagePath);
        $settings->set('home_intro_image', '');
        $this->currentIntroImagePath = null;
    }

    public function clearHeroVideo(): void
    {
        $this->hero_video = null;
        $this->removeHeroVideoFile = true;
    }

    public function clearHeroSlideVideo(int $index): void
    {
        $this->hero_slide_videos[$index] = null;
        $this->hero_slide_remove_videos[$index] = true;
    }

    public function render()
    {
        return view('livewire.admin.settings.edit', [
            'uploader' => app(ImageUploader::class),
            'videoUploader' => app(\App\Services\VideoUploader::class),
        ])->layout('layouts.admin', ['heading' => 'Site settings']);
    }
}
