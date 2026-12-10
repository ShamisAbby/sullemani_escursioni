<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourImage extends Model
{
    public $timestamps = false;

    protected $fillable = ['tour_id', 'media_id', 'alt', 'sort_order'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function altText(Tour $tour): string
    {
        return $this->alt ?: ($this->media?->alt ?: $tour->title);
    }
}
