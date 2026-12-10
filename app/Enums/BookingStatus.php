<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case UnderReview = 'under_review';
    case AwaitingPayment = 'awaiting_payment';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    /** Admin label (English). */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::UnderReview => 'Under review',
            self::AwaitingPayment => 'Awaiting payment',
            self::Confirmed => 'Confirmed',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
            self::Completed => 'Completed',
        };
    }

    /** Public label (Italian), shown to travellers. */
    public function itLabel(): string
    {
        return match ($this) {
            self::Pending => 'In attesa',
            self::UnderReview => 'In verifica',
            self::AwaitingPayment => 'In attesa di pagamento',
            self::Confirmed => 'Confermata',
            self::Rejected => 'Rifiutata',
            self::Cancelled => 'Annullata',
            self::Completed => 'Completata',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::UnderReview => 'sky',
            self::AwaitingPayment => 'violet',
            self::Confirmed => 'emerald',
            self::Rejected, self::Cancelled => 'rose',
            self::Completed => 'slate',
        };
    }

    /**
     * Statuses an administrator may move a booking to with the generic
     * "change status" action. Confirmation has its own explicit action.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::UnderReview, self::AwaitingPayment, self::Rejected, self::Cancelled],
            self::UnderReview => [self::Pending, self::AwaitingPayment, self::Rejected, self::Cancelled],
            self::AwaitingPayment => [self::UnderReview, self::Rejected, self::Cancelled],
            self::Confirmed => [self::Cancelled, self::Completed],
            self::Rejected => [self::UnderReview],
            self::Cancelled => [self::UnderReview],
            self::Completed => [],
        };
    }

    public function canBeConfirmed(): bool
    {
        return in_array($this, [self::Pending, self::UnderReview, self::AwaitingPayment], true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
