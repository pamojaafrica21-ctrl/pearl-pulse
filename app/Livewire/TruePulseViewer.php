<?php

namespace App\Livewire;

use App\Models\InstagramMedia;
use App\Services\InstagramGraphService;
use App\Services\SettingService;
use Livewire\Component;

class TruePulseViewer extends Component
{
    public int $limit = 0;

    public bool $compact = false;

    public bool $showTitle = true;

    public ?int $selectedId = null;

    public function open(int $id, InstagramGraphService $instagram): void
    {
        $media = InstagramMedia::query()->find($id);
        if (! $media) {
            return;
        }

        if ($instagram->isConfigured()) {
            $media = $instagram->refreshMediaUrls($media);
            $instagram->syncComments($media);
        }

        $this->selectedId = $media->id;
    }

    public function previous(InstagramGraphService $instagram): void
    {
        $this->step(-1, $instagram);
    }

    public function next(InstagramGraphService $instagram): void
    {
        $this->step(1, $instagram);
    }

    public function close(): void
    {
        $this->selectedId = null;
    }

    protected function step(int $direction, InstagramGraphService $instagram): void
    {
        if (! $this->selectedId) {
            return;
        }

        $ids = $this->feedQuery()->pluck('id')->values();
        $index = $ids->search($this->selectedId);
        if ($index === false || $ids->count() <= 1) {
            return;
        }

        $targetIndex = ($index + $direction + $ids->count()) % $ids->count();
        $this->open((int) $ids[$targetIndex], $instagram);
    }

    protected function feedQuery()
    {
        $query = InstagramMedia::query()
            ->orderByDesc('posted_at')
            ->orderByDesc('id');

        if ($this->limit > 0) {
            $query->limit($this->limit);
        }

        return $query;
    }

    public function render(SettingService $settings, InstagramGraphService $instagram)
    {
        $items = $this->feedQuery()->get();

        $selected = $this->selectedId
            ? InstagramMedia::query()->with('comments')->find($this->selectedId)
            : null;

        return view('livewire.true-pulse-viewer', [
            'items' => $items,
            'selected' => $selected,
            'instagramUrl' => $settings->social()['instagram'] ?? '',
            'hashtag' => $instagram->hashtag(),
            'configured' => $instagram->isConfigured() || $items->isNotEmpty(),
        ]);
    }
}
