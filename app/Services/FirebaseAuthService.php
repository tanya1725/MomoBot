<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirebaseAuthService
{
    public function verifyIdToken(?string $idToken): ?string
    {
        $apiKey = config('services.firebase.web_api_key');

        if (!$apiKey || !$idToken) {
            return null;
        }

        try {
            $response = Http::timeout(10)->post(
                'https://identitytoolkit.googleapis.com/v1/accounts:lookup',
                [
                    'idToken' => $idToken,
                ] + ['key' => $apiKey]
            );

            if (!$response->successful()) {
                return null;
            }

            $uid = $response->json('users.0.localId');

            return is_string($uid) && $uid !== '' ? $uid : null;
        } catch (Throwable $exception) {
            Log::warning('Firebase ID token verification failed.', [
                'exception' => get_class($exception),
            ]);

            return null;
        }
    }
}
