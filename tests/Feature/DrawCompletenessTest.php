<?php

namespace Tests\Feature;

use App\Mail\MagicLinkMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DrawCompletenessTest extends TestCase
{
    use RefreshDatabase;

    public static function sizes(): array
    {
        return array_map(fn (int $size) => [$size], range(3, 40));
    }

    #[DataProvider('sizes')]
    public function test_draw_01_and_02_all_members_are_assigned_and_can_reveal(int $size): void
    {
        Mail::fake();
        $owner = User::create(['email' => 'owner@example.com', 'name' => 'Owner']);
        $this->actingAs($owner)->post('/groups', ['name' => 'Christmas', 'description' => 'Completeness test', 'participate' => 1])->assertRedirect();
        $group = DB::table('groups')->value('id');
        $rows = [];
        for ($i = 1; $i < $size; $i++) {
            $rows[] = "Member $i,member$i@example.com";
        }
        $this->post("/groups/$group/bulk", ['participants' => implode("\n", $rows)])->assertRedirect();
        $members = DB::table('group_members')->where('group_id', $group)->get();
        self::assertCount($size, $members);
        Mail::fake();
        $this->post("/groups/$group/close")->assertRedirect();
        Mail::assertSentCount($size);
        foreach ($members as $member) {
            $email = User::findOrFail($member->user_id)->email;
            Mail::assertSent(MagicLinkMail::class, fn ($mail) => $mail->hasTo($email) && $mail->groupId === (int) $group && $mail->purpose === 'draw');
        }
        $assignments = DB::table('assignments')->where('group_id', $group)->get();
        self::assertCount($size, $assignments);
        $ids = $members->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        self::assertSame($ids, $assignments->pluck('giver_id')->map(fn ($id) => (int) $id)->sort()->values()->all());
        self::assertSame($ids, $assignments->pluck('recipient_id')->map(fn ($id) => (int) $id)->sort()->values()->all());
        $byGiver = $assignments->keyBy('giver_id');
        foreach ($members as $member) {
            $assignment = $byGiver->get($member->id);
            self::assertNotEquals($assignment->giver_id, $assignment->recipient_id);
            self::assertNotEquals($assignment->giver_id, $byGiver->get($assignment->recipient_id)->recipient_id);
            $recipient = $members->firstWhere('id', $assignment->recipient_id);
            $this->actingAs(User::findOrFail($member->user_id))->post("/groups/$group/reveal")->assertRedirect();
            $this->get("/groups/$group")->assertOk()->assertViewHas('recipient', $recipient->name);
            $this->post("/groups/$group/acknowledge")->assertRedirect();
        }
        self::assertSame($size, DB::table('assignments')->where('group_id', $group)->whereNotNull('revealed_at')->count());
        self::assertSame($size, DB::table('assignments')->where('group_id', $group)->whereNotNull('confirmed_at')->count());
        Mail::fake();
        $this->actingAs($owner)->post("/groups/$group/close")->assertRedirect();
        $this->post("/groups/$group/verify")->assertRedirect();
        $this->post("/groups/$group/remind")->assertRedirect();
        Mail::assertNothingSent();
        self::assertEquals($assignments->pluck('recipient_id', 'giver_id')->all(), DB::table('assignments')->where('group_id', $group)->pluck('recipient_id', 'giver_id')->all());
    }
}
