<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GroupController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('login');
Route::view('/terms', 'legal.terms');
Route::view('/privacy', 'legal.privacy');
Route::view('/cookies', 'legal.cookies');
Route::post('/cookies/acknowledge', function (Request $request) {
    $request->session()->put('cookie_notice_acknowledged', true);

    return redirect()->back();
});
Route::post('/login', [AuthController::class, 'requestLink'])->middleware('throttle:10,1,magic-request:');
Route::get('/login/{token}', [AuthController::class, 'confirm'])->where('token', '[a-f0-9]{64}');
Route::post('/login/{token}', [AuthController::class, 'login'])->where('token', '[a-f0-9]{64}')->middleware('throttle:20,1,magic-consume:');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');
Route::get('/join/{token}', [GroupController::class, 'joinPage'])->where('token', '[a-f0-9]{64}')->middleware('throttle:30,1,join-page:');
Route::middleware('auth')->group(function () {
    Route::post('/join/{token}', [GroupController::class, 'join'])->where('token', '[a-f0-9]{64}')->middleware('throttle:10,1,join-post:');
    Route::post('/groups/{id}/sharing', [GroupController::class, 'sharing'])->whereNumber('id');
    Route::post('/groups/{id}/edit', [GroupController::class, 'edit'])->whereNumber('id');
    Route::post('/groups/{id}/delete', [GroupController::class, 'delete'])->whereNumber('id');
    Route::post('/groups/{id}/leave', [GroupController::class, 'leave'])->whereNumber('id');
    Route::post('/groups/{id}/participate', [GroupController::class, 'participate'])->whereNumber('id');
    Route::post('/groups/{id}/members/{member}/name', [GroupController::class, 'rename'])->whereNumber('id')->whereNumber('member');
    Route::post('/groups/{id}/members/{member}/remove', [GroupController::class, 'remove'])->whereNumber('id')->whereNumber('member');
    Route::get('/groups', [GroupController::class, 'index']);
    Route::get('/groups/create', [GroupController::class, 'create']);
    Route::post('/groups', [GroupController::class, 'store']);
    Route::get('/groups/{id}', [GroupController::class, 'show'])->whereNumber('id');
    Route::post('/groups/{id}/members', [GroupController::class, 'add'])->whereNumber('id')->middleware('throttle:20,1,member-add:');
    Route::post('/groups/{id}/members/{member}/resend', [GroupController::class, 'resend'])->whereNumber('id')->whereNumber('member')->middleware('throttle:10,1,invite-resend:');
    Route::post('/groups/{id}/bulk', [GroupController::class, 'bulk'])->whereNumber('id')->middleware('throttle:10,1,bulk-add:');
    Route::post('/groups/{id}/close', [GroupController::class, 'close'])->whereNumber('id');
    Route::post('/groups/{id}/reveal', [GroupController::class, 'reveal'])->whereNumber('id');
    Route::post('/groups/{id}/acknowledge', [GroupController::class, 'acknowledge'])->whereNumber('id');
    Route::post('/groups/{id}/remind', [GroupController::class, 'remind'])->whereNumber('id');
    Route::post('/groups/{id}/verify', [GroupController::class, 'verify'])->whereNumber('id');
    Route::post('/groups/{id}/archive', [GroupController::class, 'archive'])->whereNumber('id');
});

Route::post('/locale/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, ['en', 'el'], true), 404);
    $request->session()->put('locale', $locale);

    return redirect()->back();
});
