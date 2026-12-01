<?php

namespace Tests\Feature;

use App\Mail\MagicLinkMail;
use App\Models\User;
use App\Services\MagicLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_01_request_sends_email(): void
    {
        Mail::fake();
        $this->post('/login', ['email' => 'santa@example.com'])->assertRedirect();
        Mail::assertSent(MagicLinkMail::class);
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'santa@example.com', 'email_verified_at' => null]);
    }

    public function test_auth_02_confirmation_does_not_consume_and_post_is_single_use(): void
    {
        $user = User::create(['email' => 'santa@example.com']);
        $token = app(MagicLinks::class)->issue($user);
        $this->get('/login/'.$token)->assertOk();
        $this->assertGuest();
        $this->post('/login/'.$token)->assertRedirect('/groups');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login/'.$token)->assertStatus(410);
        $this->assertGuest();
    }

    public function test_auth_02_expired_token_is_rejected(): void
    {
        $user = User::create(['email' => 'santa@example.com']);
        $token = app(MagicLinks::class)->issue($user);
        $this->travel(31)->minutes();
        $this->post('/login/'.$token)->assertStatus(410);
        $this->assertGuest();
    }

    public function test_auth_02_tokens_are_not_stored_in_plaintext(): void
    {
        $token = app(MagicLinks::class)->issue(User::create(['email' => 'santa@example.com']));
        $this->assertDatabaseHas('magic_links', ['token_hash' => hash('sha256', $token)]);
        $this->assertDatabaseMissing('magic_links', ['token_hash' => $token]);
    }

    public function test_auth_04_successful_login_resets_email_cooldown(): void
    {
        Mail::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'same@example.com'])->assertRedirect();
            Mail::assertSentCount($i + 1);
            $token = Mail::sent(MagicLinkMail::class)->last()->token;
            $this->get('/login/'.$token)->assertOk();
            $this->post('/login', ['email' => 'SAME@example.com'])->assertRedirect();
            Mail::assertSentCount($i + 1);
            $this->post('/login/'.$token)->assertRedirect('/groups');
            $this->post('/logout')->assertRedirect('/');
        }
    }

    public function test_auth_04_cooldown_expires_without_login(): void
    {
        Mail::fake();
        $this->post('/login', ['email' => 'same@example.com'])->assertRedirect();
        $this->travel(14)->minutes();
        $this->post('/login', ['email' => 'same@example.com'])->assertRedirect();
        Mail::assertSentCount(1);
        $this->travel(1)->minutes();
        $this->post('/login', ['email' => 'same@example.com'])->assertRedirect();
        Mail::assertSentCount(2);
    }

    public function test_ux_03_branded_email_and_website(): void
    {
        foreach (['login', 'draw', 'reminder'] as $purpose) {
            $html = (new MagicLinkMail(str_repeat('a', 64), null, $purpose))->render();
            self::assertStringContainsString('makeasite.gr', $html);
            self::assertStringContainsString('https://github.com/spaniakos/SecretSanta', $html);
            self::assertStringContainsString('<img', $html);
        }
        $this->get('/')->assertSee('makeasite.gr')->assertSee('https://github.com/spaniakos/SecretSanta');
    }

    public function test_ux_03_credit_links_open_safely_in_new_tabs(): void
    {
        $pages = [$this->get('/')->getContent(), $this->get('/missing-page')->getContent()];
        foreach (['login', 'invitation', 'draw', 'reminder'] as $purpose) {
            $pages[] = (new MagicLinkMail(str_repeat('a', 64), null, $purpose))->render();
        }
        foreach ($pages as $html) {
            foreach (['https://makeasite.gr', 'https://github.com/spaniakos/SecretSanta'] as $url) {
                self::assertStringContainsString('href="'.$url.'" target="_blank" rel="noopener noreferrer"', $html);
            }
        }
    }

    public function test_auth_03_request_and_consumption_have_independent_ip_limits(): void
    {
        Mail::fake();
        for ($i = 0; $i < 5; $i++) {
            $email = "santa{$i}@example.com";
            $this->post('/login', ['email' => $email])->assertRedirect();
            $user = User::where('email', $email)->firstOrFail();
            $token = app(MagicLinks::class)->issue($user);
            $this->post('/login/'.$token)->assertRedirect('/groups');
            $this->post('/logout')->assertRedirect('/');
            $invite = User::create(['email' => "invite{$i}@example.com"]);
            $token = app(MagicLinks::class)->issue($invite);
            $this->post('/login/'.$token)->assertRedirect('/groups');
            $this->post('/logout')->assertRedirect('/');
        }
        for ($i = 5; $i < 10; $i++) {
            $this->post('/login', ['email' => "santa{$i}@example.com"])->assertRedirect();
        }
        $this->post('/login', ['email' => 'over-limit@example.com'])->assertStatus(429);
    }
}
