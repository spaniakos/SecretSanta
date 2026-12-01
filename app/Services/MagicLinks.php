<?php

namespace App\Services;

use App\Mail\MagicLinkMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class MagicLinks
{
    public function issue(User $user, ?int $groupId = null, string $purpose = 'login'): string
    {
        $token = bin2hex(random_bytes(32));
        DB::table('magic_links')->insert(['user_id' => $user->id, 'group_id' => $groupId, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes($purpose === 'login' ? 30 : 2880), 'created_at' => now(), 'updated_at' => now()]);

        return $token;
    }

    public function send(User $user, ?int $groupId = null, string $purpose = 'login'): void
    {
        Mail::to($user->email)->send(new MagicLinkMail($this->issue($user, $groupId, $purpose), $groupId, $purpose));
    }

    public function consume(string $token): ?User
    {
        return DB::transaction(function () use ($token) {
            $query = DB::table('magic_links')->where('token_hash', hash('sha256', $token))->whereNull('consumed_at')->where('expires_at', '>', now());
            $link = (clone $query)->first();
            if (! $link || $query->update(['consumed_at' => now()]) !== 1) {
                return null;
            }
            $user = User::findOrFail($link->user_id);
            $user->email_verified_at ??= now();
            $user->save();

            return $user;
        }, 3);
    }
}
