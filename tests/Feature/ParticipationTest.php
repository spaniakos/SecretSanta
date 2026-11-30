<?php

namespace Tests\Feature;

use App\Mail\MagicLinkMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class ParticipationTest extends TestCase
{
    use RefreshDatabase;

    public function test_draw_05_confirmation_and_reminders_are_private_and_idempotent(): void
    {
        Mail::fake();
        $owner = User::create(['email' => 'owner@example.com']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Party', 'description' => 'Test', 'participate' => 0])->assertRedirect();
        $id = DB::table('groups')->value('id');
        foreach (['Alice', 'Bob', 'Carol'] as $name) {
            $this->post("/groups/$id/members", ['name' => $name, 'email' => strtolower($name).'@example.com'])->assertRedirect();
        }
        $this->post("/groups/$id/remind")->assertStatus(409);
        $this->post("/groups/$id/close")->assertRedirect();
        $this->post("/groups/$id/acknowledge")->assertForbidden();
        $alice = User::where('email', 'alice@example.com')->firstOrFail();
        $this->actingAs($alice)->post("/groups/$id/acknowledge")->assertStatus(409);
        $this->get("/groups/$id")->assertOk()->assertDontSee('Participation status');
        $this->post("/groups/$id/remind")->assertForbidden();
        $this->post("/groups/$id/reveal")->assertRedirect();
        $this->post("/groups/$id/acknowledge")->assertRedirect();
        $before = DB::table('assignments')->whereNotNull('confirmed_at')->value('confirmed_at');
        self::assertNotNull($before);
        $this->travel(2)->minutes();
        $this->post("/groups/$id/acknowledge")->assertRedirect();
        self::assertSame($before, DB::table('assignments')->whereNotNull('confirmed_at')->value('confirmed_at'));
        $this->actingAs($owner)->get("/groups/$id")->assertSee('Participation status')->assertSee('1 / 3');
        Mail::fake();
        $this->post("/groups/$id/remind")->assertRedirect();
        Mail::assertSentCount(2);
        Mail::assertSent(MagicLinkMail::class, fn ($mail) => $mail->hasTo('bob@example.com') && $mail->purpose === 'reminder');
        Mail::assertSent(MagicLinkMail::class, fn ($mail) => $mail->hasTo('carol@example.com') && $mail->purpose === 'reminder');
        $this->post("/groups/$id/remind")->assertStatus(429);
        Mail::assertSentCount(2);
    }
}
