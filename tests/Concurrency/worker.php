<?php

use App\Http\Controllers\GroupController;
use App\Models\User;
use App\Services\MagicLinks;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\HttpException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $ownerId, $groupId, $operation, $ready, $start] = $argv;
Mail::fake();
$user = User::findOrFail((int) $ownerId);
$request = Request::create('/', 'POST', ['name' => 'Concurrent', 'email' => 'concurrent@example.com']);
$request->setUserResolver(fn () => $user);
touch($ready);
$deadline = microtime(true) + 15;
while (! file_exists($start)) {
    if (microtime(true) > $deadline) {
        exit(2);
    }
    usleep(1000);
}
try {
    if ($operation === 'consume') {
        echo $app->make(MagicLinks::class)->consume($groupId) ? 'ok' : '410';
        exit;
    }
    if ($operation === 'remove') {
        $member = DB::table('group_members')->where('group_id', (int) $groupId)->where('user_id', '!=', $user->id)->value('id');
        $app->call([GroupController::class, 'remove'], ['request' => $request, 'id' => (int) $groupId, 'member' => $member]);
        echo 'ok';
        exit;
    }
    if ($operation === 'join') {
        $guest = User::where('email', 'race-joiner@example.com')->firstOrFail();
        $request->setUserResolver(fn () => $guest);
        $app->call([GroupController::class, 'join'], ['request' => $request, 'token' => str_repeat('a', 64)]);
        echo 'ok';
        exit;
    }
    $app->call([GroupController::class, $operation], ['request' => $request, 'id' => (int) $groupId]);
    echo 'ok';
} catch (HttpException $e) {
    echo $e->getStatusCode();
}
