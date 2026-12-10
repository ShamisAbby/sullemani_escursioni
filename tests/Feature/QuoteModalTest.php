<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteModalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_quote_popup_is_on_every_page_but_not_on_the_quote_page(): void
    {
        $this->get('/')->assertOk()->assertSee('id="qm-title"', false);
        $html = $this->get('/contatti')->assertOk()->getContent();
        $this->assertStringContainsString('id="qm-name"', $html);
        $this->assertStringContainsString('id="inq-name"', $html);
        $this->assertSame(1, substr_count($html, 'id="qm-name"'), 'no duplicate ids');

        $this->get('/richiedi-preventivo')->assertOk()->assertDontSee('id="qm-title"', false)->assertSee('id="qp-name"', false);
    }

    public function test_errors_reopen_the_popup_and_stay_out_of_the_contact_form(): void
    {
        $this->from('/contatti')->post(route('quote.store'), ['_form' => 'qm', 'name' => 'Mario'] + $this->spamFields())
            ->assertRedirect('/contatti')->assertSessionHasErrors(['email', 'message']);

        $html = $this->get('/contatti')->getContent();
        $this->assertStringContainsString('quoteModal(true)', $html);
        $this->assertStringContainsString('id="qm-name" name="name" value="Mario"', $html);
        $this->assertStringContainsString('id="inq-name" name="name" value=""', $html);
    }
}
