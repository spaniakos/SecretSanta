<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class DrawIntegrityCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_draw_04_only_owner_can_verify_persisted_assignments_without_disclosure_or_changes(): void
    {
        Mail::fake();
        $owner = User::create(['email' => 'owner@example.com']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Party', 'description' => 'Test', 'participate' => 0])->assertRedirect();
        $id = DB::table('groups')->value('id');
        $this->get("/groups/$id")->assertDontSee('Verify draw');
        $this->post("/groups/$id/verify")->assertStatus(409);
        foreach (['Alice', 'Bob', 'Carol'] as $name) {
            $this->post("/groups/$id/members", ['name' => $name, 'email' => strtolower($name).'@example.com'])->assertRedirect();
        }
        $this->post("/groups/$id/close")->assertRedirect();
        $this->get("/groups/$id")->assertSee('Verify draw');
        $before = DB::table('assignments')->get()->toArray();
        $this->post("/groups/$id/verify")->assertRedirect("/groups/$id")->assertSessionHas('status', 'Draw verified: all 3 participants give and receive exactly once.');
        self::assertEquals($before, DB::table('assignments')->get()->toArray());
        $this->actingAs(User::where('email', 'alice@example.com')->firstOrFail())->get("/groups/$id")->assertDontSee('Verify draw');
        $this->post("/groups/$id/verify")->assertForbidden();
        $this->actingAs(User::create(['email' => 'outsider@example.com']))->post("/groups/$id/verify")->assertForbidden();
        $this->actingAs($owner);
        DB::table('assignments')->where('id', $before[0]->id)->delete();
        $this->post("/groups/$id/verify")->assertRedirect("/groups/$id")->assertSessionHasErrors(['integrity' => 'Draw verification failed. Assignments have not been changed.']);
        $this->assertDatabaseCount('assignments', 2);
    }
}
