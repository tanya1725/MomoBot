<?php

namespace App\Http\Middleware;

use App\Exceptions\FirebaseAuthenticationException;
use App\Models\User;
use App\Services\FirebaseIdentityVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateFirebaseUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = $request->header('Authorization', '');

        if (!preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches)) {
            return response()->json(['error' => 'Please sign in to continue.'], 401);
        }

        try {
            $identity = app(FirebaseIdentityVerifier::class)->verify($matches[1]);
        } catch (FirebaseAuthenticationException $exception) {
            return response()->json(['error' => $exception->getMessage()], $exception->httpStatus);
        }

        $user = User::firstOrNew(['firebase_uid' => $identity['localId']]);
        $user->name = $identity['displayName'] ?? $identity['email'] ?? 'MomoBot user';
        $user->email = $identity['email'] ?? null;
        $user->photo = $identity['photoUrl'] ?? null;
        $user->save();

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('firebase_identity', $identity);

        return $next($request);
    }
}
