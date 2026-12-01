<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_legal_01_public_policies_and_essential_cookie_notice(): void
    {
        $this->get('/')->assertOk()->assertSee('Terms and Conditions')->assertSee('Privacy Policy')->assertSee('Cookie settings')->assertSee('Essential cookies only');
        $this->get('/terms')->assertOk()->assertSee('AGPL-3.0')->assertSee('mandatory');
        $this->get('/privacy')->assertOk()->assertSee('email')->assertSee('IP address')->assertSee('Hellenic Data Protection Authority');
        $this->get('/cookies')->assertOk()->assertSee('XSRF-TOKEN')->assertSee('No advertising or analytics cookies');
        $this->post('/cookies/acknowledge')->assertRedirect()->assertSessionHas('cookie_notice_acknowledged', true);
        $this->get('/')->assertOk()->assertDontSee('Essential cookies only')->assertSee('Cookie settings');
        $this->get('/cookies')->assertOk()->assertSee('Essential cookies only');
    }

    public function test_legal_02_greek_policies(): void
    {
        $this->post('/locale/el')->assertRedirect();
        $this->get('/terms')->assertOk()->assertSee('Όροι και Προϋποθέσεις');
        $this->get('/privacy')->assertOk()->assertSee('Πολιτική Απορρήτου');
        $this->get('/cookies')->assertOk()->assertSee('Πολιτική Cookies');
    }
}
