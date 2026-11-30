<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Services\MagicLinks;
use App\Models\User;
final class AuthTest extends TestCase {
    use RefreshDatabase;
    public function test_auth_01_request_sends_email(): void {
        Mail::fake();
        $this->post('/login',['email'=>'santa@example.com'])->assertRedirect();
        Mail::assertSent(\App\Mail\MagicLinkMail::class);
        $this->assertGuest();
        $this->assertDatabaseHas('users',['email'=>'santa@example.com','email_verified_at'=>null]);
    }
    public function test_auth_02_confirmation_does_not_consume_and_post_is_single_use(): void {
        $user=User::create(['email'=>'santa@example.com']);
        $token=app(MagicLinks::class)->issue($user);
        $this->get('/login/'.$token)->assertOk();
        $this->assertGuest();
        $this->post('/login/'.$token)->assertRedirect('/groups');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login/'.$token)->assertStatus(410);
        $this->assertGuest();
    }
    public function test_auth_02_expired_token_is_rejected(): void {
        $user=User::create(['email'=>'santa@example.com']);
        $token=app(MagicLinks::class)->issue($user);
        $this->travel(31)->minutes();
        $this->post('/login/'.$token)->assertStatus(410);
        $this->assertGuest();
    }
    public function test_auth_02_tokens_are_not_stored_in_plaintext(): void {
        $token=app(MagicLinks::class)->issue(User::create(['email'=>'santa@example.com']));
        $this->assertDatabaseHas('magic_links',['token_hash'=>hash('sha256',$token)]);
        $this->assertDatabaseMissing('magic_links',['token_hash'=>$token]);
    }
}
