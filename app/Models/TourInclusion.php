<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TourInclusion extends Model
{
    public $timestamps = false;

    protected $fillable = ['tour_id', 'type', 'text', 'needs_review', 'sort_order'];

    protected function casts(): array
    {
        return ['needs_review' => 'boolean'];
    }
}
