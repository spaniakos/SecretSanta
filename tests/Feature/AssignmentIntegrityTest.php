<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AssignmentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_aud_04_cross_group_assignment_is_rejected_by_database(): void
    {
        $owner = User::create(['email' => 'owner@example.com']);
        $groups = [];
        $members = [];
        foreach (['First', 'Second'] as $name) {
            $groups[] = $id = DB::table('groups')->insertGetId(['owner_id' => $owner->id, 'name' => $name, 'description' => 'Test']);
            $members[] = DB::table('group_members')->insertGetId(['group_id' => $id, 'user_id' => $owner->id, 'name' => 'Owner']);
        }

        $this->expectException(QueryException::class);
        DB::table('assignments')->insert(['group_id' => $groups[0], 'giver_id' => $members[0], 'recipient_id' => $members[1]]);
    }
}
