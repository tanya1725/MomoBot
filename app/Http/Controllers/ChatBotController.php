<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Message;


class ChatBotController extends Controller
{
public function chat(Request $request)
{
    try {
        
        $request->validate([
            "message" => "required",
            "user_id" => "required"
        ]);

        $userId = $request->user_id;
        $msg = $request->message;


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
        return response()->json([
            'reply' => get_class($e) . ': ' . $e->getMessage()
        ], 500);
    }
}
public function getMessages($user_id)
{
    return Message::where('user_id', $user_id)
                  ->orderBy('created_at', 'asc')
                  ->get();
}

    public function page()
    {
        return view('chat');
    }
}
