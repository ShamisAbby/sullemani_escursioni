<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItineraryItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['tour_id', 'day_number', 'time_label', 'title', 'description', 'location', 'duration_label', 'sort_order'];
}
