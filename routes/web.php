<?php

use App\Http\Controllers\ChatBotController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/chat', [ChatBotController::class, 'page']);
Route::post('/chatbot', [ChatBotController::class, 'chat']);
Route::post('/save-user', [UserController::class, 'saveUser']);
Route::get('/messages/{user_id}', [ChatBotController::class, 'getMessages']);

Route::get('/__momobot_diagnostic', function () {
    $log = storage_path('logs/laravel.log');
    if (!file_exists($log)) return response('Laravel log not found', 404);
    $lines = file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return response(implode("\n", array_slice($lines ?: [], -120)), 200)
        ->header('Content-Type', 'text/plain');
});