<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class GroupTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $email): User
    {
        return User::create(['email' => $email, 'email_verified_at' => now(), 'name' => 'Participant']);
    }

    public function test_grp_03_and_04_append_close_and_freeze(): void
    {
        Mail::fake();
        $owner = $this->person('owner@example.com');
        $this->actingAs($owner)->post('/groups', ['name' => 'Christmas', 'description' => 'Party', 'participate' => 1])->assertRedirect();
        $id = DB::table('groups')->value('id');
        $this->post("/groups/$id/close")->assertSessionHasErrors();
        foreach (['a', 'b', 'c', 'd'] as $name) {
            $this->post("/groups/$id/members", ['name' => $name, 'email' => $name.'@example.com'])->assertRedirect();
        }
        $this->post("/groups/$id/close")->assertRedirect();
        $this->assertDatabaseCount('assignments', 5);
        $before = DB::table('assignments')->get()->toArray();
        $this->post("/groups/$id/close")->assertRedirect();
        $this->assertEquals($before, DB::table('assignments')->get()->toArray());
        $this->post("/groups/$id/members", ['name' => 'Late', 'email' => 'late@example.com'])->assertStatus(409);
        $this->assertDatabaseCount('group_members', 5);
    }

    public function test_grp_05_outsiders_cannot_view_or_change_group(): void
    {
        $owner = $this->person('owner@example.com');
        $outsider = $this->person('other@example.com');
        Mail::fake();
        $this->actingAs($owner)->post('/groups', ['name' => 'Private', 'description' => 'Party'])->assertRedirect();
        $id = DB::table('groups')->value('id');
        $this->actingAs($outsider)->get("/groups/$id")->assertForbidden();
        $this->post("/groups/$id/close")->assertForbidden();
        $this->post("/groups/$id/members", ['name' => 'Other', 'email' => 'other@example.com'])->assertForbidden();
    }
}
