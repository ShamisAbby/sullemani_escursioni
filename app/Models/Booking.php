<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PriceBasis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class Booking extends Model
{
    /**
     * Only traveller-supplied fields are mass assignable. Pricing, status and
     * confirmation fields are always set explicitly by server-side code.
     */
    protected $fillable = [
        'travel_date', 'adults', 'children', 'full_name', 'email', 'phone', 'country',
        'pickup_location', 'special_requests', 'preferred_contact',
    ];

    public const CONTACT_METHODS = [
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
        'phone' => 'Telefono',
    ];

    /** Admin (English) versions of the labels above. */
    public const CONTACT_METHODS_EN = [
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
        'phone' => 'Phone',
    ];

    public const PAYMENT_STATUSES_EN = [
        'unpaid' => 'Unpaid',
        'deposit' => 'Deposit received',
        'paid' => 'Paid',
        'refunded' => 'Refunded',
    ];

    /** Italian: printed on the customer PDF. */
    public const PAYMENT_STATUSES = [
        'unpaid' => 'Non pagato',
        'deposit' => 'Acconto ricevuto',
        'paid' => 'Pagato',
        'refunded' => 'Rimborsato',
    ];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'confirmed_date' => 'date',
            'privacy_accepted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'status' => BookingStatus::class,
            'price_basis' => PriceBasis::class,
            'unit_price' => 'decimal:2',
            'child_unit_price' => 'decimal:2',
            'estimated_total' => 'decimal:2',
            'final_price' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class)->withTrashed();
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(TourOption::class, 'tour_option_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function history(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->latest('id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(BookingNote::class)->latest();
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class)->latest();
    }

    public function participants(): int
    {
        return (int) $this->adults + (int) $this->children;
    }

    /**
     * Signed link that lets the traveller see the status of their own request
     * without an account. Valid for 180 days.
     */
    public function statusUrl(): string
    {
        return URL::temporarySignedRoute('booking.status', now()->addDays(180), ['booking' => $this->reference]);
    }

    public function effectiveDate()
    {
        return $this->confirmed_date ?? $this->travel_date;
    }
}
