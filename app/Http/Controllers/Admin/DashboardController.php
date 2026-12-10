<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\Review;
use App\Models\Tour;
use App\Support\Analytics;
use App\Support\Settings;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $stats = [
            'tours' => Tour::count(),
            'published' => Tour::published()->count(),
            'pending_bookings' => Booking::whereIn('status', [BookingStatus::Pending->value, BookingStatus::UnderReview->value])->count(),
            'confirmed_bookings' => Booking::where('status', BookingStatus::Confirmed->value)->count(),
            'new_inquiries' => Inquiry::where('status', 'new')->count(),
            'pending_reviews' => Review::where('status', 'pending')->count(),
            'failed_emails' => EmailLog::where('status', 'failed')->count(),
        ];

        $canBookings = $user->hasPermission('bookings');

        // Requests waiting for a decision, oldest first: they are the most urgent
        $needsAction = $canBookings
            ? Booking::whereIn('status', [BookingStatus::Pending->value, BookingStatus::UnderReview->value])->oldest()->take(6)->get()
            : collect();

        // Confirmed trips in the next 14 days
        $upcoming = $canBookings
            ? Booking::where('status', BookingStatus::Confirmed->value)
                ->where(fn ($q) => $q->whereBetween('confirmed_date', [today(), today()->addDays(14)])
                    ->orWhere(fn ($q) => $q->whereNull('confirmed_date')->whereBetween('travel_date', [today(), today()->addDays(14)])))
                ->get()->sortBy(fn ($b) => $b->effectiveDate())->take(6)->values()
            : collect();

        // Booking requests per day over the last 14 days (for the small bar chart)
        $chart = collect();
        if ($canBookings) {
            $from = today()->subDays(13);
            $perDay = Booking::where('created_at', '>=', $from)->get(['created_at'])
                ->groupBy(fn ($b) => $b->created_at->toDateString())->map->count();
            for ($d = $from->copy(); $d->lte(today()); $d->addDay()) {
                $chart->push(['date' => $d->copy(), 'count' => (int) ($perDay[$d->toDateString()] ?? 0)]);
            }
        }

        $latestInquiries = $user->hasPermission('inquiries') ? Inquiry::latest()->take(4)->get() : collect();
        $recentActivity = $user->isSuperAdmin() ? ActivityLog::with('user')->latest('id')->take(7)->get() : collect();

        // Launch checklist: what is done and what still needs the owner's input
        $toursToReview = Tour::whereNotNull('review_notes')->where('review_notes', '!=', '')->count();
        $toursWithoutImage = Tour::published()->whereNull('featured_image_id')->count();
        $pagesToReview = Page::whereNotNull('review_notes')->where('review_notes', '!=', '')->count();
        $checklist = [
            ['WhatsApp number', (bool) Settings::whatsappDigits(), route('admin.settings.edit', 'contatti'), 'Set the business number so the WhatsApp buttons appear.'],
            ['Company email', (bool) Settings::get('company_email'), route('admin.settings.edit', 'azienda'), 'Shown on the website, in emails and on PDFs.'],
            ['Booking notifications', ! empty(Settings::notificationEmails('bookings')), route('admin.profile.edit').'#notifiche', 'Choose who receives new bookings and inquiries by email.'],
            ['Email sending', config('mail.default') !== 'log', route('admin.settings.edit', 'email'), 'MAIL_MAILER is "log": emails are not delivered yet.'],
            ['Tour photos', $toursWithoutImage === 0, route('admin.tours.index'), $toursWithoutImage.' published tours have no main photo.'],
            ['Tour details verified', $toursToReview === 0, route('admin.tours.index', ['da_verificare' => 1]), $toursToReview.' tours still have notes to verify.'],
            ['Legal pages', $pagesToReview === 0, route('admin.pages.index'), $pagesToReview.' pages to complete (privacy, terms…).'],
        ];

        // Website analytics (visitors, page views, conversion) for the chosen period
        $analytics = $analyticsSummary = $analyticsSeries = $analyticsLocations = null;
        if ($user->hasPermission('analytics')) {
            $analytics = Analytics::fromRequest($request, 'week');
            $analyticsSummary = $analytics->summary();
            $analyticsSeries = $analytics->series();
            $analyticsLocations = $analytics->locations();
        }

        // Who receives the website's emails (shown on the dashboard)
        $notify = null;
        if ($user->hasPermission('bookings') || $user->hasPermission('inquiries')) {
            $notify = [
                'bookings' => Settings::notificationEmails('bookings'),
                'inquiries' => Settings::notificationEmails('inquiries'),
                'mine' => ($user->notify_bookings && $user->hasPermission('bookings')) || ($user->notify_inquiries && $user->hasPermission('inquiries')),
                'fallback' => Settings::subscribedAdmins()->isEmpty() && trim((string) Settings::get('booking_notification_emails', '')) === '',
            ];
        }

        return view('admin.dashboard', compact('notify', 'stats', 'needsAction', 'upcoming', 'chart', 'latestInquiries', 'recentActivity', 'checklist', 'analytics', 'analyticsSummary', 'analyticsSeries', 'analyticsLocations'));
    }
}
