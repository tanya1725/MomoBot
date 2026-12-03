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

Route::get('/__chat_test', function () {
    $request = Illuminate\Http\Request::create('/chatbot', 'POST', [
        'message' => 'hello',
        'user_id' => 'test-user'
    ]);

    return app(ChatBotController::class)->chat($request);
});