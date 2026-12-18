<?php

use App\Http\Controllers\ChatBotController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/chat', [ChatBotController::class, 'page']);
Route::middleware('firebase.auth')->group(function () {
    Route::post('/chatbot', [ChatBotController::class, 'chat'])->middleware('throttle:60,1');
    Route::post('/save-user', [UserController::class, 'saveUser']);
    Route::get('/messages/{user_id}', [ChatBotController::class, 'getMessages']);
});