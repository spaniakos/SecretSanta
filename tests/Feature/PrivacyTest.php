<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_draw_03_nonparticipating_owner_cannot_reveal_and_members_only_see_own_assignment(): void
    {
        Mail::fake();
        $owner = User::create(['email' => 'owner@example.com', 'name' => 'Owner']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Private Christmas', 'description' => 'Test', 'participate' => 0])->assertRedirect();
        $id = DB::table('groups')->value('id');
        foreach (['Alice', 'Bob', 'Carol'] as $name) {
            $this->post("/groups/$id/members", ['name' => $name, 'email' => strtolower($name).'@example.com'])->assertRedirect();
        }
        $this->post("/groups/$id/close")->assertRedirect();
        $this->post("/groups/$id/reveal")->assertForbidden();
        $this->get("/groups/$id")->assertOk()->assertViewHas('recipient', null);
        $alice = User::where('email', 'alice@example.com')->firstOrFail();
        $member = DB::table('group_members')->where('group_id', $id)->where('user_id', $alice->id)->first();
        $assignment = DB::table('assignments')->where('giver_id', $member->id)->first();
        $recipient = DB::table('group_members')->where('id', $assignment->recipient_id)->value('name');
        $this->actingAs($alice)->get("/groups/$id")->assertViewHas('recipient', null);
        $this->post("/groups/$id/reveal")->assertRedirect();
        $this->get("/groups/$id")->assertViewHas('recipient', $recipient);
        $this->assertSame(1, DB::table('assignments')->whereNotNull('revealed_at')->count());
    }
}
