<?php

namespace App\Models\Concerns;

trait HasSeo
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function seoName(): string
    {
        return (string) ($this->name ?? $this->title ?? '');
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->seoName().' | '.config('app.name');
    }

    public function seoDescription(): string
    {
        if ($this->meta_description) {
            $text = (string) $this->meta_description;
        } elseif (! empty($this->teaser)) {
            $text = (string) $this->teaser;
        } elseif (! empty($this->excerpt)) {
            $text = (string) $this->excerpt;
        } else {
            $text = (string) ($this->description ?? $this->overview ?? $this->body ?? $this->content ?? '');
        }

        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)));

        // Descriptions shorter than ~110 characters waste space in search results, so they get a
        // brand-relevant suffix to land in the recommended 120–160 character range. Longer ones are untouched.
        if (mb_strlen($text) < 110) {
            $name = $this->seoName();
            $suffix = 'Private, tailor-made safari journeys across Uganda, Rwanda, Kenya and Tanzania with Pearl Pulse Safaris.';
            $text = $text !== ''
                ? rtrim($text, " .—-").'. '.$suffix
                : ($name !== '' ? $name.' — ' : '').$suffix;
        }

        return $text;
    }
}
