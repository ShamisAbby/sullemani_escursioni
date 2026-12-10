<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $fillable = ['location', 'label', 'url', 'parent_id', 'new_tab', 'is_active', 'sort_order'];

    public const LOCATIONS = [
        'header' => 'Main menu',
        'footer_explore' => 'Footer – Explore',
        'footer_info' => 'Footer – Information',
    ];

    protected function casts(): array
    {
        return ['new_tab' => 'boolean', 'is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('is_active', true)->orderBy('sort_order');
    }

    public function href(): string
    {
        return str_starts_with($this->url, 'http') || str_starts_with($this->url, 'mailto:') || str_starts_with($this->url, 'tel:')
            ? $this->url
            : url($this->url);
    }

    public function isCurrent(): bool
    {
        $path = trim(parse_url($this->href(), PHP_URL_PATH) ?? '/', '/');
        $current = trim(request()->path(), '/');

        return $path === '' ? $current === '' : ($current === $path || str_starts_with($current, $path.'/'));
    }
}
