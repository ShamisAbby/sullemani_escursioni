<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeSection extends Model
{
    protected $fillable = ['key', 'label', 'eyebrow', 'title', 'subtitle', 'body', 'data', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return ['data' => 'array', 'is_visible' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }

    public function items(): array
    {
        return $this->data['items'] ?? [];
    }
}
