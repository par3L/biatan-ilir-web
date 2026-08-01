<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts a route group to specific roles (SRS §3.1).
 *
 * Used as a coarse first gate on the staff areas; per-record decisions still go
 * through the policies, so a role check here never replaces authorisation.
 */
final class EnsureRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        $allowed = array_map(
            fn (string $name): Role => Role::from($name),
            $roles,
        );

        abort_unless($user->hasRole(...$allowed), 403, 'Anda tidak memiliki hak akses untuk halaman ini.');

        return $next($request);
    }
}
