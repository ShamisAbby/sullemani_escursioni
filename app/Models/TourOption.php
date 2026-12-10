<?php

namespace App\Models;

use App\Enums\PriceBasis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourOption extends Model
{
    protected $fillable = [
        'tour_id', 'name', 'description', 'duration_label', 'price', 'price_basis', 'child_price', 'group_prices',
        'min_participants', 'max_participants', 'included', 'availability_info',
        'is_default', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'child_price' => 'decimal:2',
            'group_prices' => 'array',
            'price_basis' => PriceBasis::class,
            'included' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
