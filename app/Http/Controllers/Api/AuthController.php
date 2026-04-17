<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function store(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! password_verify($credentials['password'], $user->password)) {
            abort(JsonResponse::HTTP_UNAUTHORIZED, 'Invalid credentials.');
        }

        $plainTextToken = Str::random(64);

        $token = $user->apiTokens()->create([
            'name' => $credentials['device_name'],
            'token' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDays(30),
        ]);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $plainTextToken,
            'expires_at' => $token->expires_at?->toIso8601String(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');

        abort_if($token === null, JsonResponse::HTTP_UNAUTHORIZED, 'Missing bearer token.');

        $token->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }
}
