<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * token issuance for the citizen api (srs §6.4).
 *
 * the api is stateless: a citizen exchanges their credentials for a sanctum
 * personal access token and sends it as a bearer token on every subsequent
 * call. only citizen-side accounts (warga and ketua rt) are served; staff roles
 * work through the web dashboard and are refused a token here, keeping the api
 * surface to the confirmed public + citizen scope.
 */
class AuthController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * exchange email + password for a personal access token.
     */
    public function token(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        // one generic error for a bad email, a bad password or a staff account,
        // so the endpoint cannot be used to enumerate registered users.
        if ($user === null
            || ! Hash::check($credentials['password'], $user->password)
            || ! in_array($user->role, [Role::Citizen, Role::Rt], true)
        ) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        if ($user->account_status === AccountStatus::Rejected
            || $user->account_status === AccountStatus::Inactive
        ) {
            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak dapat digunakan. Hubungi kantor kampung.',
            ]);
        }

        $token = $user->createToken(
            $credentials['device_name'],
            ['submission:read', 'submission:write'],
        );

        $this->audit->log('api.token.issue', $user, "Token API diterbitkan untuk perangkat {$credentials['device_name']}.");

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * the authenticated citizen's own profile.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->loadMissing('resident'));
    }

    /**
     * revoke the token used for the current request (single-device logout).
     */
    public function logout(Request $request): JsonResponse
    {
        // the api is token-only (no first-party session on the api group), so
        // the current token is always a persisted, deletable access token.
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Token dicabut.']);
    }
}
