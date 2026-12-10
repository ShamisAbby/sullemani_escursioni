<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AdminResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class EmailDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_email_uses_the_branded_template(): void
    {
        $sent = [];
        Event::listen(MessageSent::class, function (MessageSent $e) use (&$sent) { $sent[] = $e->message->getHtmlBody(); });

        $this->actingAs($this->superAdmin(['email' => 'boss@example.com']))
            ->post(route('admin.settings.test-email'))->assertSessionHas('success');

        $this->assertCount(1, $sent);
        $this->assertStringContainsString('Your email is working', $sent[0]);
        $this->assertStringContainsString('images/logo-mark-white.png', $sent[0]);
    }

    public function test_password_reset_email_uses_the_branded_template(): void
    {
        $user = User::factory()->create(['name' => 'Amina']);
        $html = (string) (new AdminResetPassword('token-123'))->toMail($user)->render();

        $this->assertStringContainsString('Reset your password', $html);
        $this->assertStringContainsString('Hello Amina', $html);
        $this->assertStringContainsString('token-123', $html);
    }
}
