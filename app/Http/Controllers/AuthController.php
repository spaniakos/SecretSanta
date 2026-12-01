<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MagicLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class AuthController
{
    public function requestLink(Request $request, MagicLinks $links)
    {
        $email = strtolower(trim($request->validate(['email' => 'required|email|max:254'])['email']));
        $key = 'magic-email:'.hash('sha256', $email);
        if (Cache::add($key, true, 900)) {
            try {
                $links->send(User::firstOrCreate(['email' => $email]));
            } catch (\Exception $e) {
                Cache::forget($key);
                logger()->warning('Magic link delivery failed');
            }
        }

        return redirect('/')->with('status', __('Check your inbox for your magic link.'));
    }

    public function confirm(string $token)
    {
        abort_unless(DB::table('magic_links')->where('token_hash', hash('sha256', $token))->whereNull('consumed_at')->where('expires_at', '>', now())->exists(), 410);

        return response()->view('confirm', ['token' => $token])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    public function login(Request $request, string $token, MagicLinks $links)
    {
        $groupId = DB::table('magic_links')->where('token_hash', hash('sha256', $token))->value('group_id');
        $user = $links->consume($token);
        abort_unless($user !== null, 410);
        Cache::forget('magic-email:'.hash('sha256', strtolower(trim($user->email))));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($groupId !== null && DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->exists() ? '/groups/'.$groupId : '/groups');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
