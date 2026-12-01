<?php

namespace Tests\Feature;

use App\Mail\MagicLinkMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_ux_01_switch_to_greek(): void
    {
        $this->post('/locale/el')->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Ας ξεκινήσει η μαγεία!');
    }

    public function test_ux_01_reject_unknown_language(): void
    {
        $this->post('/locale/fr')->assertNotFound();
    }

    public function test_ux_01_greek_validation_and_email(): void
    {
        Mail::fake();
        $this->post('/locale/el')->assertRedirect();
        $this->post('/login', ['email' => 'invalid'])->assertSessionHasErrors(['email' => 'Το πεδίο email πρέπει να είναι έγκυρη διεύθυνση email.']);
        $this->post('/login', ['email' => 'greek@example.com'])->assertRedirect();
        Mail::assertSent(MagicLinkMail::class, function (MagicLinkMail $mail) {
            return str_contains($mail->render(), 'Ο σύνδεσμος λήγει σε 30 λεπτά.');
        });
    }
}
