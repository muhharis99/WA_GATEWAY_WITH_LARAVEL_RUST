<?php
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\SessionController;
use Illuminate\Support\Facades\Route;
Route::get('/v1/health',fn()=>response()->json(['status'=>'ok','service'=>'wa-gateway-api']));
Route::prefix('v1')->middleware(['auth:sanctum','throttle:60,1'])->group(function():void{
 Route::get('/sessions',[SessionController::class,'index']);
 Route::post('/sessions',[SessionController::class,'store']);
 Route::post('/sessions/{whatsAppSession}/connect',[SessionController::class,'connect']);
 Route::post('/sessions/{whatsAppSession}/logout',[SessionController::class,'logout']);
 Route::get('/messages',[MessageController::class,'index']);
 Route::post('/messages',[MessageController::class,'store']);
});