<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\QuestionQuota;
use App\Models\Message;


class ChatBotController extends Controller
{
public function chat(Request $request, QuestionQuota $questionQuota)
{
    try {
        
        $request->validate([
            "message" => "required|string|max:4000",
        ]);

        $user = $request->user();
        $userId = $user->firebase_uid;
        $msg = $request->message;

        $usage = $questionQuota->consume($user);

        if (!$usage['allowed']) {
            return response()->json([
                'reply' => "You've reached today's {$usage['limit']}-question limit on the {$usage['plan']} plan. Upgrade your plan or try again tomorrow.",
                'limit' => $usage['limit'],
                'used' => $usage['used'],
                'plan' => $usage['plan'],
            ], 429);
        }

        Message::create([
            'user_id' => $userId,
            'message' => $msg,
            'sender' => 'user'
        ]);

        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            return response()->json([
                'reply' => 'Gemini API key is missing. Please configure GEMINI_API_KEY.'
            ], 500);
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}";

        $response = Http::timeout(30)->post($url, [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $msg]
                    ]
                ]
            ]
        ]);

        if (!$response->successful()) {
            $detail = $response->json('error.message')
                ?? $response->body()
                ?? 'Unknown Gemini API error';

            return response()->json([
                'reply' => "Gemini API error ({$response->status()}): {$detail}"
            ], 502);
        }

        $reply =
            $response['candidates'][0]['content']['parts'][0]['text']
            ?? 'No response from Gemini.';


        Message::create([
            'user_id' => $userId,
            'message' => $reply,
            'sender' => 'bot'
        ]);


        return response()->json(['reply' => $reply]);

    } catch (\Throwable $e) {
        Log::error('Chat request failed.', ['exception' => $e]);

        return response()->json([
            'reply' => 'Unable to process your question right now. Please try again.',
        ], 500);
    }
}
public function getMessages(Request $request, $user_id)
{
    abort_unless($request->user()->firebase_uid === $user_id, 403);

    return Message::where('user_id', $user_id)
                  ->orderBy('created_at', 'asc')
                  ->get();
}

    public function page()
    {
        return view('chat');
    }
}
