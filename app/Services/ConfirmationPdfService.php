<?php

namespace App\Services;

use App\Models\Booking;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Builds the booking confirmation PDF from the confirmed booking data
 * and stores it on the private (non public) disk.
 */
class ConfirmationPdfService
{
    public const DISK = 'local';

    public function generate(Booking $booking): string
    {
        if (! $booking->confirmed_at) {
            throw new RuntimeException('PDF requested for a booking that is not confirmed.');
        }

        $booking->loadMissing(['tour.inclusions', 'tour.itinerary', 'option', 'confirmer']);

        $pdf = Pdf::loadView('pdf.booking-confirmation', [
            'booking' => $booking,
            'tour' => $booking->tour,
            'logo' => $this->logoDataUri(),
            'settings' => Settings::all(),
        ])->setPaper('a4');

        $path = 'confirmations/'.$booking->reference.'.pdf';
        Storage::disk(self::DISK)->put($path, $pdf->output());

        $booking->forceFill(['confirmation_pdf_path' => $path])->saveQuietly();

        return $path;
    }

    public function ensure(Booking $booking): string
    {
        if ($booking->confirmation_pdf_path && Storage::disk(self::DISK)->exists($booking->confirmation_pdf_path)) {
            return $booking->confirmation_pdf_path;
        }

        return $this->generate($booking);
    }

    public function absolutePath(Booking $booking): string
    {
        return Storage::disk(self::DISK)->path($this->ensure($booking));
    }

    protected function logoDataUri(): ?string
    {
        $file = public_path('images/logo.png');
        if (! is_file($file)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($file));
    }
}
