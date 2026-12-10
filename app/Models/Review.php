<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'tour_id', 'name', 'email', 'country', 'rating', 'title', 'body', 'travel_date',
        'source', 'source_note', 'ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'travel_date' => 'date',
            'moderated_at' => 'datetime',
            'rating' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class)->withTrashed();
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', ReviewStatus::Approved->value);
    }
}
