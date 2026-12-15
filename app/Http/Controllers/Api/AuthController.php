<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\DbContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Sanctum token authentication: login -> Bearer token -> logout. */
class AuthController extends Controller
{
    /** What a token may do, by role of its owner (least privilege). */
    public const ABILITIES = [
        User::ROLE_CUSTOMER => ['skills:read', 'workers:read', 'requests:read', 'requests:create'],
        User::ROLE_WORKER => ['skills:read', 'requests:read', 'requests:respond'],
        User::ROLE_ADMIN => ['skills:read', 'workers:read', 'requests:read'],   // read-only API for admins
    ];

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:60'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // One message for every failure, so the API does not reveal which emails exist.
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->is_active) {
            throw ValidationException::withMessages(['email' => [__('Invalid credentials, or the account is deactivated.')]]);
        }

        DbContext::set($user);   // Row-Level Security: the new token row belongs to this user

        $abilities = self::ABILITIES[$user->role] ?? [];
        $token = $user->createToken($data['device_name'] ?? 'api', $abilities, now()->addDays(7));

        return response()->json([
            'token' => $token->plainTextToken,      // shown ONCE; only its SHA-256 hash is stored
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'abilities' => $abilities,
            'user' => (new UserResource($user))->resolve(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('workerProfile');
        $profile = $user->workerProfile;

        return response()->json([
            'user' => (new UserResource($user))->resolve(),
            'worker_profile' => $profile ? [
                'id' => $profile->id,
                'phone' => $profile->phone,
                'location' => $profile->location,
                'experience_years' => (int) $profile->experience,
                'availability' => $profile->availability,
            ] : null,
            'abilities' => $user->currentAccessToken()->abilities ?? [],
        ]);
    }

    /** Revokes ONLY the token used for this request. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('Logged out.')]);
    }
}
