<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class BulkTest extends TestCase
{
    use RefreshDatabase;

    public function test_grp_02_bulk_entry_is_atomic_and_rejects_duplicate_members(): void
    {
        Mail::fake();
        $owner = User::create(['email' => 'owner@example.com']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Group', 'description' => 'Christmas'])->assertRedirect();
        $id = DB::table('groups')->value('id');
        $this->post("/groups/$id/bulk", ['participants' => "Alice,alice@example.com\nBob,bob@example.com"])->assertRedirect();
        $this->assertDatabaseCount('group_members', 3);
        $this->post("/groups/$id/bulk", ['participants' => "Carol,carol@example.com\nAlice,alice@example.com"])->assertSessionHasErrors();
        $this->assertDatabaseCount('group_members', 3);
        $this->post("/groups/$id/close")->assertRedirect();
        $this->post("/groups/$id/bulk", ['participants' => 'Late,late@example.com'])->assertStatus(409);
    }
}
