<?php

namespace App\Http\Middleware;

use App\Services\ApiTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer-токен для API статистики: нет токена / отозван → 401; больше 60 запросов в минуту на токен → 429.
 */
class AuthenticateApiToken
{
    public function __construct(private ApiTokenService $tokens)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $token = $plain ? $this->tokens->findActive($plain) : null;

        if ($token === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $key = 'api-token:' . $token->id;
        if (RateLimiter::tooManyAttempts($key, 60)) {
            return response()->json(['message' => 'Too Many Attempts.'], 429, [
                'Retry-After' => RateLimiter::availableIn($key),
            ]);
        }
        RateLimiter::hit($key, 60);

        $token->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->attributes->set('apiToken', $token);

        return $next($request);
    }
}
