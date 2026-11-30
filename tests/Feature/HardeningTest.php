<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_draw_03_smtp_failure_does_not_undo_group_closure(): void
    {
        $owner = User::create(['email' => 'owner@example.com']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Christmas', 'description' => 'Party'])->assertRedirect();
        $id = DB::table('groups')->value('id');
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP unavailable'));
        foreach (['Alice', 'Bob'] as $name) {
            $this->post("/groups/$id/members", ['name' => $name, 'email' => strtolower($name).'@example.com'])->assertRedirect();
        }
        $this->assertDatabaseCount('group_members', 3);
        $this->post("/groups/$id/close")->assertRedirect();
        $this->assertNotNull(DB::table('groups')->where('id', $id)->value('closed_at'));
        $this->assertDatabaseCount('assignments', 3);
    }

    public function test_auth_03_email_limit_is_enforced(): void
    {
        Mail::fake();
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'same@example.com'])->assertRedirect();
        }
        Mail::assertSentCount(3);
        $this->assertDatabaseCount('magic_links', 3);
    }

    public function test_grp_05_dashboard_isolates_groups(): void
    {
        $a = User::create(['email' => 'a@example.com']);
        $b = User::create(['email' => 'b@example.com']);
        $this->actingAs($a)->post('/groups', ['name' => 'Private A', 'description' => 'Party'])->assertRedirect();
        $this->actingAs($b)->post('/groups', ['name' => 'Private B', 'description' => 'Party'])->assertRedirect();
        $this->get('/groups')->assertOk()->assertSee('Private B')->assertDontSee('Private A');
        $this->actingAs($a)->get('/groups')->assertOk()->assertSee('Private A')->assertDontSee('Private B');
    }
}
