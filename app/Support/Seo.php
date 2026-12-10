<?php

namespace App\Support;

use App\Models\Media;

/**
 * SEO data passed to the public layout: title, description, canonical, Open Graph and JSON-LD.
 */
class Seo
{
    public array $schemas = [];

    public function __construct(
        public string $title = '',
        public string $description = '',
        public ?string $canonical = null,
        public ?string $image = null,
        public string $type = 'website',
        public string $robots = 'index,follow',
        public array $breadcrumbs = [],
    ) {
    }

    public static function make(?string $title = null, ?string $description = null): self
    {
        return new self(
            title: $title ?: Settings::get('seo_default_title'),
            description: $description ?: Settings::get('seo_default_description'),
        );
    }

    public function image(?Media $media): self
    {
        if ($media) {
            $this->image = $media->url();
        }

        return $this;
    }

    public function noindex(): self
    {
        $this->robots = 'noindex,nofollow';

        return $this;
    }

    public function canonical(string $url): self
    {
        $this->canonical = $url;

        return $this;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    /** @param array<int, array{0:string,1:?string}> $items [label, url] pairs, home is added automatically */
    public function breadcrumbs(array $items): self
    {
        $this->breadcrumbs = array_merge([['Home', route('home')]], $items);

        return $this;
    }

    public function schema(array $schema): self
    {
        $this->schemas[] = $schema;

        return $this;
    }

    public function fullTitle(): string
    {
        $suffix = (string) Settings::get('seo_title_suffix', '');
        $title = trim($this->title);

        if ($suffix && ! str_contains($title, trim($suffix, ' |-–'))) {
            $candidate = $title.$suffix;
            // Keep titles reasonably short for search results
            return mb_strlen($candidate) <= 70 ? $candidate : $title;
        }

        return $title;
    }

    public function metaDescription(): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($this->description)));

        return mb_strlen($text) > 160 ? rtrim(mb_substr($text, 0, 157), " ,.;:").'…' : $text;
    }

    public function canonicalUrl(): string
    {
        return $this->canonical ?: url()->current();
    }

    public function imageUrl(): ?string
    {
        if ($this->image) {
            return $this->image;
        }

        $id = Settings::get('default_og_image_id');
        if ($id && $media = Media::find($id)) {
            return $media->url();
        }

        return asset('images/og-default.jpg');
    }

    public function breadcrumbSchema(): ?array
    {
        if (count($this->breadcrumbs) < 2) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($this->breadcrumbs)->values()->map(fn ($crumb, $i) => array_filter([
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $crumb[0],
                'item' => $crumb[1] ?? null,
            ]))->all(),
        ];
    }
}
