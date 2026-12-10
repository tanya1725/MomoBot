<?php

namespace App\Services;

use App\Exceptions\FirebaseAuthenticationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class FirebaseIdentityVerifier
{
    /**
     * @return array{localId: string, displayName?: string, email?: string, photoUrl?: string}
     */
    public function verify(string $idToken): array
    {
        $apiKey = config('services.firebase.web_api_key');

        if (!$apiKey) {
            throw new FirebaseAuthenticationException('Firebase authentication is not configured.', 500);
        }

        try {
            $response = Http::timeout(10)->post(
                'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . urlencode($apiKey),
                ['idToken' => $idToken]
            );
        } catch (ConnectionException $exception) {
            throw new FirebaseAuthenticationException('Firebase authentication service is unavailable.', 503);
        }

        if (!$response->successful()) {
            if ($response->serverError()) {
                throw new FirebaseAuthenticationException('Firebase authentication service is unavailable.', 503);
            }

            throw new FirebaseAuthenticationException('Your login has expired. Please sign in again.');
        }

        $identity = $response->json('users.0');

        if (!is_array($identity) || empty($identity['localId'])) {
            throw new FirebaseAuthenticationException('Your login could not be verified.');
        }

        return $identity;
    }
}
