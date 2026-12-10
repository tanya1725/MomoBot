<?php

use App\Http\Controllers\ChatBotController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/chat', [ChatBotController::class, 'page']);
Route::get('/payment', function () {
    return view('payment');
});
Route::post('/chatbot', [ChatBotController::class, 'chat']);
Route::post('/save-user', [UserController::class, 'saveUser']);
Route::get('/messages/{user_id}', [ChatBotController::class, 'getMessages']);
