<?php

namespace Tests\Feature;

use App\Mail\MagicLinkMail;
use App\Models\User;
use App\Services\MagicLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class InvitationExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_05_invitation_survives_47_hours_and_does_not_block_login(): void
    {
        Mail::fake();
        $owner = User::create(['email' => 'owner@example.com']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Party', 'description' => 'Test'])->assertRedirect();
        $id = DB::table('groups')->value('id');
        $this->post("/groups/$id/members", ['name' => 'Guest', 'email' => 'guest@example.com'])->assertRedirect();
        $mail = Mail::sent(MagicLinkMail::class)->last();
        self::assertSame('invitation', $mail->purpose);
        self::assertStringContainsString('48 hours', $mail->render());
        $this->post('/logout');
        $this->post('/login', ['email' => 'guest@example.com'])->assertRedirect();
        Mail::assertSentCount(2);
        $this->travel(47)->hours();
        $this->post('/login/'.$mail->token)->assertRedirect("/groups/$id");
        $this->post('/logout');
        $this->post('/login/'.$mail->token)->assertStatus(410)->assertSee('Fork on GitHub');
    }

    public function test_auth_05_all_email_purposes_have_correct_expiry(): void
    {
        Mail::fake();
        $user = User::create(['email' => 'guest@example.com']);
        foreach (['invitation', 'draw', 'reminder', 'login'] as $purpose) {
            app(MagicLinks::class)->send($user, null, $purpose);
        }
        $mails = Mail::sent(MagicLinkMail::class);
        $this->travel(31)->minutes();
        $this->post('/login/'.$mails[3]->token)->assertStatus(410);
        $this->travel(24)->hours();
        foreach ([0, 1, 2] as $i) {
            $this->get('/login/'.$mails[$i]->token)->assertOk();
        }
        $this->travel(24)->hours();
        foreach ([0, 1, 2] as $i) {
            $this->post('/login/'.$mails[$i]->token)->assertStatus(410)->assertSee('Request a new sign-in link');
        }
        $this->post('/login', ['email' => $user->email])->assertRedirect();
        Mail::assertSentCount(5);
    }

    public function test_ux_04_error_pages_are_branded(): void
    {
        $this->get('/missing-page')->assertNotFound()->assertSee('makeasite.gr')->assertSee('Fork on GitHub');
        $this->get('/login/'.str_repeat('a', 64))->assertStatus(410)->assertSee('Request a new sign-in link');
        $this->actingAs(User::create(['email' => 'outsider@example.com']))->get('/groups/99999')->assertNotFound()->assertSee('makeasite.gr');
    }
}
