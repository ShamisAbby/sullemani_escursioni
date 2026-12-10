<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TourController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Administration (/admin)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware('admin.locale')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.attempt');
        Route::get('password/dimenticata', [Admin\PasswordResetController::class, 'request'])->name('password.request');
        Route::post('password/dimenticata', [Admin\PasswordResetController::class, 'email'])->middleware('throttle:admin-login')->name('password.email');
        Route::get('password/reimposta/{token}', [Admin\PasswordResetController::class, 'reset'])->name('password.reset');
        Route::post('password/reimposta', [Admin\PasswordResetController::class, 'update'])->middleware('throttle:admin-login')->name('password.update');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('profilo', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profilo', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profilo/notifiche', [Admin\ProfileController::class, 'updateNotifications'])->name('profile.notifications');
        Route::post('profilo/foto', [Admin\ProfileController::class, 'updateAvatar'])->name('profile.avatar');
        Route::delete('profilo/foto', [Admin\ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

        Route::middleware('permission:tours')->group(function () {
            Route::resource('tours', Admin\TourController::class)->except('show');
            Route::post('tours/{tour}/duplica', [Admin\TourController::class, 'duplicate'])->name('tours.duplicate');
            Route::get('tours/{tour}/anteprima', [Admin\TourController::class, 'preview'])->name('tours.preview');
            Route::patch('tours/{tour}/stato', [Admin\TourController::class, 'status'])->name('tours.status');
            Route::get('faq-generali', [Admin\FaqController::class, 'index'])->name('faqs.index');
            Route::put('faq-generali', [Admin\FaqController::class, 'update'])->name('faqs.update');
        });

        Route::middleware('permission:taxonomies')->group(function () {
            Route::resource('categorie', Admin\CategoryController::class)->except('show')->parameters(['categorie' => 'category'])->names('categories');
            Route::resource('destinazioni', Admin\DestinationController::class)->except('show')->parameters(['destinazioni' => 'destination'])->names('destinations');
        });

        Route::middleware('permission:bookings')->group(function () {
            Route::get('prenotazioni', [Admin\BookingController::class, 'index'])->name('bookings.index');
            Route::get('prenotazioni/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
            Route::put('prenotazioni/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
            Route::patch('prenotazioni/{booking}/stato', [Admin\BookingController::class, 'status'])->name('bookings.status');
            Route::post('prenotazioni/{booking}/conferma', [Admin\BookingController::class, 'confirm'])->name('bookings.confirm');
            Route::post('prenotazioni/{booking}/reinvia-conferma', [Admin\BookingController::class, 'resend'])->name('bookings.resend');
            Route::post('prenotazioni/{booking}/messaggio', [Admin\BookingController::class, 'message'])->name('bookings.message');
            Route::post('prenotazioni/{booking}/note', [Admin\BookingController::class, 'note'])->name('bookings.note');
            Route::get('prenotazioni/{booking}/pdf', [Admin\BookingController::class, 'pdf'])->name('bookings.pdf');
            Route::post('prenotazioni/{booking}/pdf', [Admin\BookingController::class, 'regeneratePdf'])->name('bookings.pdf.regenerate');
            Route::get('email', [Admin\EmailLogController::class, 'index'])->name('emails.index');
            Route::post('email/{emailLog}/riprova', [Admin\EmailLogController::class, 'retry'])->name('emails.retry');
        });

        Route::middleware('permission:inquiries')->group(function () {
            Route::get('richieste', [Admin\InquiryController::class, 'index'])->name('inquiries.index');
            Route::get('richieste/{inquiry}', [Admin\InquiryController::class, 'show'])->name('inquiries.show');
            Route::put('richieste/{inquiry}', [Admin\InquiryController::class, 'update'])->name('inquiries.update');
        });

        Route::middleware('permission:reviews')->group(function () {
            Route::resource('recensioni', Admin\ReviewController::class)->except('show')->parameters(['recensioni' => 'review'])->names('reviews');
            Route::patch('recensioni/{review}/moderazione', [Admin\ReviewController::class, 'moderate'])->name('reviews.moderate');
        });

        Route::middleware('permission:media')->group(function () {
            Route::get('media', [Admin\MediaController::class, 'index'])->name('media.index');
            Route::post('media', [Admin\MediaController::class, 'store'])->name('media.store');
            Route::put('media/{media}', [Admin\MediaController::class, 'update'])->name('media.update');
            Route::delete('media/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');
        });
        // Picker used inside other forms (any admin who can edit content may browse images)
        Route::get('media/selettore', [Admin\MediaController::class, 'picker'])->name('media.picker');
        Route::post('media/carica', [Admin\MediaController::class, 'quickUpload'])->name('media.quick-upload');

        Route::middleware('permission:content')->group(function () {
            Route::get('homepage', [Admin\HomeSectionController::class, 'index'])->name('home.index');
            Route::get('homepage/{section}', [Admin\HomeSectionController::class, 'edit'])->name('home.edit');
            Route::put('homepage/{section}', [Admin\HomeSectionController::class, 'update'])->name('home.update');
            Route::resource('pagine', Admin\PageController::class)->except('show')->parameters(['pagine' => 'page'])->names('pages');
            Route::get('menu', [Admin\MenuController::class, 'index'])->name('menus.index');
            Route::post('menu', [Admin\MenuController::class, 'store'])->name('menus.store');
            Route::put('menu/{menuItem}', [Admin\MenuController::class, 'update'])->name('menus.update');
            Route::delete('menu/{menuItem}', [Admin\MenuController::class, 'destroy'])->name('menus.destroy');
        });

        Route::middleware('permission:seo')->group(function () {
            Route::get('seo', [Admin\SeoController::class, 'index'])->name('seo.index');
            Route::post('seo/reindirizzamenti', [Admin\SeoController::class, 'storeRedirect'])->name('seo.redirects.store');
            Route::delete('seo/reindirizzamenti/{redirect}', [Admin\SeoController::class, 'destroyRedirect'])->name('seo.redirects.destroy');
        });

        Route::get('statistiche', [Admin\AnalyticsController::class, 'index'])->middleware('permission:analytics')->name('analytics.index');

        Route::middleware('can:super-admin')->group(function () {
            Route::get('impostazioni/{group?}', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('impostazioni/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::post('impostazioni/email/test', [Admin\SettingController::class, 'testEmail'])->name('settings.test-email');
            Route::post('utenti/{user}/reset-password', [Admin\UserController::class, 'sendPasswordReset'])->middleware('throttle:6,1')->name('users.password-reset');
            Route::resource('utenti', Admin\UserController::class)->except('show')->parameters(['utenti' => 'user'])->names('users');
            Route::get('attivita', [Admin\ActivityLogController::class, 'index'])->name('activity.index');
            Route::get('manutenzione', [Admin\MaintenanceController::class, 'index'])->name('maintenance.index');
            Route::post('manutenzione/cache', [Admin\MaintenanceController::class, 'clearCache'])->name('maintenance.cache');
            Route::put('manutenzione/modalita', [Admin\MaintenanceController::class, 'toggle'])->name('maintenance.toggle');
            Route::get('manutenzione/anteprima', [Admin\MaintenanceController::class, 'preview'])->name('maintenance.preview');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Public website (Italian)
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('escursioni', [TourController::class, 'index'])->name('tours.index');
Route::get('escursioni/{tour}', [TourController::class, 'show'])->name('tours.show');
Route::post('escursioni/{tour}/prenota', [BookingController::class, 'store'])->middleware('throttle:public-forms')->name('bookings.store');
Route::post('escursioni/{tour}/recensione', [ReviewController::class, 'storeForTour'])->middleware('throttle:public-forms')->name('tours.reviews.store');

Route::get('categorie/{category}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('tour-privati', [TourController::class, 'private'])->name('tours.private');
Route::get('destinazioni', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('destinazioni/{destination}', [DestinationController::class, 'show'])->name('destinations.show');

Route::get('recensioni', [ReviewController::class, 'index'])->name('reviews.index');
Route::post('recensioni', [ReviewController::class, 'store'])->middleware('throttle:public-forms')->name('reviews.store');
Route::get('faq', [PageController::class, 'faq'])->name('faq');

Route::get('contatti', [InquiryController::class, 'contact'])->name('contact');
Route::post('contatti', [InquiryController::class, 'store'])->middleware('throttle:public-forms')->name('inquiries.store');
Route::get('richiedi-preventivo', [InquiryController::class, 'quote'])->name('quote');
Route::post('richiedi-preventivo', [InquiryController::class, 'store'])->middleware('throttle:public-forms')->name('quote.store');

Route::get('grazie-prenotazione', [BookingController::class, 'thanks'])->name('bookings.thanks');
Route::get('grazie-contatto', [InquiryController::class, 'thanks'])->name('inquiries.thanks');
Route::get('prenotazione/{booking}', [BookingController::class, 'status'])->middleware('signed')->name('booking.status');

Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');

// CMS pages (Chi siamo, Privacy Policy, Cookie Policy, Termini, Cancellazione, ...). Must stay last.
Route::get('{page}', [PageController::class, 'show'])->where('page', '[a-z0-9\-]+')->name('pages.show');
