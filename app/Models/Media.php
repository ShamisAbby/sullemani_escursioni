<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'disk', 'path', 'original_name', 'mime_type', 'size', 'width', 'height',
        'alt', 'title', 'credit', 'is_placeholder', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['is_placeholder' => 'boolean'];
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /** URL of a resized variant (sm = 640px, md = 1280px) or the original when it does not exist. */
    public function variantUrl(string $suffix): string
    {
        $target = \App\Services\MediaService::VARIANTS[$suffix] ?? null;

        // Variants are only generated for images wider than the variant size.
        if (! $target || ! $this->width || $this->width <= $target) {
            return $this->url();
        }

        return Storage::disk($this->disk)->url(\App\Services\MediaService::variantPath($this->path, $suffix));
    }

    public function srcset(): string
    {
        $parts = [];
        foreach (\App\Services\MediaService::VARIANTS as $suffix => $width) {
            if ($this->width && $this->width > $width) {
                $parts[] = $this->variantUrl($suffix).' '.$width.'w';
            }
        }
        if ($this->width) {
            $parts[] = $this->url().' '.$this->width.'w';
        }

        return implode(', ', $parts);
    }

    public function absolutePath(): string
    {
        return Storage::disk($this->disk)->path($this->path);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
