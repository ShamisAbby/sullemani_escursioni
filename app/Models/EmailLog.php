<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $fillable = ['booking_id', 'inquiry_id', 'type', 'recipient', 'subject', 'status', 'error', 'attempts', 'payload', 'sent_at'];

    public const TYPES = [
        'booking_received' => 'Request received (customer)',
        'booking_admin' => 'New booking (staff)',
        'booking_confirmed' => 'Booking confirmation with PDF (customer)',
        'booking_message' => 'Message to customer',
        'inquiry_admin' => 'New inquiry (staff)',
        'inquiry_received' => 'Inquiry received (customer)',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'sent_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
