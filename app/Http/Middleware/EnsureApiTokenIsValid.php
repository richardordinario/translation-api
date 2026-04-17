<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiTokenIsValid
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();

        if (! is_string($plainTextToken) || $plainTextToken === '') {
            abort(Response::HTTP_UNAUTHORIZED, 'Missing bearer token.');
        }

        $token = ApiToken::query()
            ->with('user')
            ->where('token', hash('sha256', $plainTextToken))
            ->first();

        if ($token === null) {
            abort(Response::HTTP_UNAUTHORIZED, 'Invalid bearer token.');
        }

        if ($token->expires_at !== null && $token->expires_at->isPast()) {
            abort(Response::HTTP_UNAUTHORIZED, 'Expired bearer token.');
        }

        $token->forceFill([
            'last_used_at' => now(),
        ])->save();

        $request->attributes->set('api_token', $token);
        $request->setUserResolver(static fn () => $token->user);

        return $next($request);
    }
}
