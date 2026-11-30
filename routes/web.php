<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
Route::view('/', 'welcome')->name('login');
Route::post('/login',[AuthController::class,'requestLink'])->middleware('throttle:10,1');
Route::get('/login/{token}',[AuthController::class,'confirm'])->where('token','[a-f0-9]{64}');
Route::post('/login/{token}',[AuthController::class,'login'])->where('token','[a-f0-9]{64}')->middleware('throttle:20,1');
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth');
