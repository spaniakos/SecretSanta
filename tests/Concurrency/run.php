<?php

use App\Models\User;
use App\Services\MagicLinks;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function ensure(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function race(int $owner, int|string $group, string $left, string $right): array
{
    $dir = sys_get_temp_dir().'/santa-'.bin2hex(random_bytes(12));
    mkdir($dir, 0700);
    $processes = [];
    try {
        foreach ([$left, $right] as $i => $operation) {
            $process = new Process([PHP_BINARY, __DIR__.'/worker.php', (string) $owner, (string) $group, $operation, "$dir/$i", "$dir/start"]);
            $process->setTimeout(30);
            $process->start();
            $processes[] = $process;
        }
        $deadline = microtime(true) + 15;
        while (! file_exists("$dir/0") || ! file_exists("$dir/1")) {
            ensure(microtime(true) < $deadline, 'Workers did not reach barrier');
            usleep(1000);
        }
        touch("$dir/start");
        $results = [];
        foreach ($processes as $process) {
            $process->wait();
            ensure($process->isSuccessful(), $process->getErrorOutput().$process->getOutput());
            $results[] = trim($process->getOutput());
        }

        return $results;
    } finally {
        foreach ($processes as $process) {
            $process->stop();
        }
        foreach (glob("$dir/*") as $file) {
            unlink($file);
        }
        rmdir($dir);
    }
}

$owner = User::create(['email' => 'race-owner@example.com']);
$members = [$owner->id];
foreach (range(1, 3) as $i) {
    $members[] = User::create(['email' => "race-$i@example.com"])->id;
}
User::create(['email' => 'race-joiner@example.com']);
foreach (['close', 'add', 'remove', 'join'] as $other) {
    $id = DB::table('groups')->insertGetId(['owner_id' => $owner->id, 'name' => 'Concurrency', 'description' => 'Test', 'created_at' => now(), 'updated_at' => now()]);
    foreach ($members as $user) {
        DB::table('group_members')->insert(['group_id' => $id, 'user_id' => $user, 'name' => 'Member', 'created_at' => now(), 'updated_at' => now()]);
    }
    if ($other === 'join') {
        DB::table('groups')->where('id', $id)->update(['join_token_hash' => hash('sha256', str_repeat('a', 64))]);
    }
    $results = race($owner->id, $id, 'close', $other);
    ensure($results[0] === 'ok', 'Closure failed');
    ensure(in_array($results[1], $other === 'close' ? ['ok'] : ['ok', '409'], true), 'Unexpected concurrent result');
    $memberIds = DB::table('group_members')->where('group_id', $id)->pluck('id')->map(fn ($value) => (int) $value)->sort()->values()->all();
    $assignments = DB::table('assignments')->where('group_id', $id)->get();
    ensure(DB::table('groups')->where('id', $id)->value('closed_at') !== null, 'Group not closed');
    ensure($assignments->pluck('giver_id')->map(fn ($value) => (int) $value)->sort()->values()->all() === $memberIds, 'Incorrect giver set');
    ensure($assignments->pluck('recipient_id')->map(fn ($value) => (int) $value)->sort()->values()->all() === $memberIds, 'Incorrect recipient set');
    foreach ($assignments as $assignment) {
        ensure($assignment->giver_id !== $assignment->recipient_id, 'Self assignment');
    }
    $expected = 4;
    if ($results[1] === 'ok') {
        $expected += match ($other) {
            'add', 'join' => 1,
            'remove' => -1,
            default => 0,
        };
    }
    ensure(count($memberIds) === $expected, 'Unexpected membership count');
    echo "DRAW-02: close vs $other passed\n";
}

$token = $app->make(MagicLinks::class)->issue($owner);
$results = race($owner->id, $token, 'consume', 'consume');
sort($results);
ensure($results === ['410', 'ok'], 'Concurrent token consumption must succeed exactly once');
echo "AUTH-02: concurrent magic-link consumption passed\n";
