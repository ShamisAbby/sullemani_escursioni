<?php

namespace Tests;

use App\Enums\ContentStatus;
use App\Models\Tour;
use App\Models\User;
use App\Support\Settings;
use App\Support\SpamGuard;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Crypt;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->withoutVite();
    }

    protected function superAdmin(array $attributes = []): User
    {
        return User::factory()->superAdmin()->create($attributes);
    }

    protected function admin(array $permissions = [], array $attributes = []): User
    {
        return User::factory()->withPermissions($permissions)->create($attributes);
    }

    protected function tour(array $attributes = []): Tour
    {
        $tour = new Tour(array_merge([
            'title' => 'Escursione di prova',
            'slug' => 'escursione-di-prova-'.uniqid(),
            'summary' => 'Una bella escursione.',
            'currency' => 'USD',
        ], $attributes));
        $tour->status = $attributes['status'] ?? ContentStatus::Published;
        $tour->save();

        return $tour;
    }

    /** Valid public form fields, with an anti-spam timestamp older than the minimum fill time. */
    protected function spamFields(): array
    {
        return [
            SpamGuard::HONEYPOT => '',
            SpamGuard::TIMESTAMP => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ];
    }

    protected function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'travel_date' => now()->addDays(10)->toDateString(),
            'adults' => 2,
            'children' => 0,
            'full_name' => 'Mario Rossi',
            'email' => 'mario.rossi@example.it',
            'phone' => '+39 333 1234567',
            'country' => 'Italia',
            'pickup_location' => 'Hotel a Nungwi',
            'special_requests' => 'Nessuna',
            'preferred_contact' => 'whatsapp',
            'privacy' => '1',
        ], $this->spamFields(), $overrides);
    }
}
