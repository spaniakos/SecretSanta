<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class OpenGroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_grp_06_share_join_remove_revoke_and_freeze(): void
    {
        Mail::fake();
        $owner = User::create(['email' => 'owner@example.com']);
        $guest = User::create(['email' => 'guest@example.com']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Party', 'description' => 'Test'])->assertRedirect();
        $id = DB::table('groups')->value('id');
        $this->post("/groups/$id/sharing", ['enabled' => 1])->assertRedirect();
        $token = session('share_token');
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        $this->assertDatabaseHas('groups', ['id' => $id, 'join_token_hash' => hash('sha256', $token)]);
        $this->actingAs($guest)->get("/join/$token")->assertOk();
        $this->post("/join/$token", ['name' => 'Guest'])->assertRedirect("/groups/$id");
        $this->post("/join/$token", ['name' => 'Guest'])->assertRedirect("/groups/$id");
        $this->assertDatabaseCount('group_members', 2);
        $member = DB::table('group_members')->where('user_id', $guest->id)->value('id');
        $this->post("/groups/$id/members/$member/remove")->assertForbidden();
        $this->actingAs($owner)->post("/groups/$id/members/$member/remove")->assertRedirect();
        $this->actingAs($guest)->post("/join/$token", ['name' => 'Guest'])->assertForbidden();
        $this->actingAs($owner)->post("/groups/$id/sharing", ['enabled' => 1])->assertRedirect();
        $newToken = session('share_token');
        self::assertNotSame($token, $newToken);
        $this->get("/join/$token")->assertNotFound();
        $this->post("/groups/$id/members", ['name' => 'Guest', 'email' => $guest->email])->assertRedirect();
        $this->post("/groups/$id/members", ['name' => 'Other', 'email' => 'other@example.com'])->assertRedirect();
        $this->post("/groups/$id/close")->assertRedirect();
        $this->post("/groups/$id/sharing", ['enabled' => 1])->assertStatus(409);
        $this->actingAs($guest)->get("/join/$newToken")->assertRedirect("/groups/$id");
        $this->post("/groups/$id/leave")->assertStatus(409);
        $this->actingAs($owner)->post("/groups/$id/edit", ['name' => 'Changed', 'description' => 'Test'])->assertStatus(409);
        $this->post("/groups/$id/delete", ['confirm' => 1])->assertStatus(409);
        $this->assertDatabaseCount('assignments', 3);
    }

    public function test_grp_07_open_group_edit_leave_and_delete(): void
    {
        Mail::fake();
        $owner = User::create(['email' => 'owner@example.com']);
        $guest = User::create(['email' => 'guest@example.com']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Party', 'description' => 'Test'])->assertRedirect();
        $id = DB::table('groups')->value('id');
        $this->post("/groups/$id/edit", ['name' => 'New party', 'description' => 'New description', 'budget' => 25])->assertRedirect();
        $this->assertDatabaseHas('groups', ['id' => $id, 'name' => 'New party']);
        $this->post("/groups/$id/members", ['name' => 'Guest', 'email' => $guest->email])->assertRedirect();
        $member = DB::table('group_members')->where('user_id', $guest->id)->value('id');
        $this->actingAs($guest)->post("/groups/$id/members/$member/name", ['name' => 'New Guest'])->assertRedirect();
        $this->assertDatabaseHas('group_members', ['id' => $member, 'name' => 'New Guest']);
        $this->post("/groups/$id/leave")->assertRedirect('/groups');
        $this->actingAs($owner)->post("/groups/$id/leave")->assertRedirect('/groups');
        $this->assertDatabaseCount('group_members', 0);
        $this->post("/groups/$id/participate", ['name' => 'Owner'])->assertRedirect();
        $this->assertDatabaseCount('group_members', 1);
        $this->post("/groups/$id/delete", ['confirm' => 1])->assertRedirect('/groups');
        $this->assertDatabaseCount('groups', 0);
    }
}
