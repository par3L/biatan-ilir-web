<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * refuses a request whose account is no longer active (srs f-03.3, br-05).
 *
 * a sanctum token proves only that it was issued and has not been revoked — it
 * says nothing about the account's *current* standing. without this check a
 * token minted while an account was active would keep working after the office
 * rejected or deactivated that account, which on a system holding population
 * data is an access-control failure, not a cosmetic one.
 *
 * applied to the token-authenticated api. the web dashboard reaches the same
 * outcome through the session guard and the policies.
 */
final class EnsureAccountIsActive
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            // authentication is another middleware's job; nothing to assert.
            return $next($request);
        }

        if (! $user->isActive()) {
            // the token itself is withdrawn as well, so a deactivated account
            // cannot keep probing with the same credential. this middleware only
            // guards the token-authenticated api, so a token is always present.
            $user->currentAccessToken()->delete();

            abort(403, 'Akun Anda tidak aktif. Hubungi kantor kampung untuk mengaktifkan kembali.');
        }

        return $next($request);
    }
}
