<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;
Route::middleware('guest')->group(function():void{
 Route::get('/login',[AuthController::class,'showLogin'])->name('login');
 Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1')->name('login.submit');
});
Route::middleware('auth')->group(function():void{
 Route::post('/logout',[AuthController::class,'logout'])->name('logout');
 Route::get('/',[DashboardController::class,'index'])->name('dashboard');
 Route::get('/sessions',[DashboardController::class,'sessions'])->name('sessions.index');
 Route::post('/sessions',[SessionController::class,'store'])->name('sessions.store');
 Route::post('/sessions/{whatsAppSession}/connect',[SessionController::class,'connect'])->name('sessions.connect');
 Route::post('/sessions/{whatsAppSession}/logout',[SessionController::class,'logout'])->name('sessions.logout');
 Route::get('/messages',[DashboardController::class,'messages'])->name('messages.index');
 Route::post('/messages',[MessageController::class,'store'])->middleware('throttle:20,1')->name('messages.store');
});