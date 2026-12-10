<?php

use App\Http\Controllers\ChatBotController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\RazorpaySubscriptionController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/chat', [ChatBotController::class, 'page']);
Route::view('/pricing', 'pricing');
Route::middleware('firebase.auth')->group(function () {
    Route::post('/chatbot', [ChatBotController::class, 'chat'])->middleware('throttle:60,1');
    Route::post('/save-user', [UserController::class, 'saveUser']);
    Route::get('/messages/{user_id}', [ChatBotController::class, 'getMessages']);
    Route::get('/api/account', [AccountController::class, 'show']);
    Route::post('/api/create-subscription', [RazorpaySubscriptionController::class, 'create'])->middleware('throttle:10,1');
    Route::post('/api/verify-subscription', [RazorpaySubscriptionController::class, 'verify'])->middleware('throttle:20,1');
    Route::post('/api/cancel-subscription', [RazorpaySubscriptionController::class, 'cancel'])->middleware('throttle:10,1');
});
Route::post('/api/razorpay/webhook', [RazorpayWebhookController::class, 'handle']);