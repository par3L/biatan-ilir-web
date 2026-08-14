<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Setting;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['sidebar_state']);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            AddSecurityHeaders::class,
        ]);

        // The JSON API is stateless and token-authenticated (SRS §6.4). It gets
        // the security headers but none of the web session/cookie stack.
        $middleware->api(append: [
            AddSecurityHeaders::class,
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
            'account.active' => EnsureAccountIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * error pages rendered in the portal shell rather than as Symfony's
         * bare white page.
         *
         * a villager who lands on a 403 needs to be told, in their own
         * language, that they are in the wrong place and where to go instead —
         * not shown an English status phrase with no way out. the Inertia page
         * keeps the header, the navigation and the footer, so the site never
         * feels like it fell over.
         *
         * three guards decide when *not* to do this:
         *
         * - the json api answers with json, handled by the rule above. an
         *   Inertia page object returned to a token client would be nonsense.
         * - with debug on, laravel's own error page and its stack trace are far
         *   more useful than a friendly message, so development is untouched.
         * - anything outside the listed statuses falls through to the default
         *   handler rather than being flattened into a generic page.
         */
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            $handled = [403, 404, 413, 419, 429, 500, 503];

            if (
                $request->is('api/*')
                || $request->expectsJson()
                || config('app.debug')
                || ! in_array($status, $handled, true)
            ) {
                return $response;
            }

            /*
             * the shell's own props, shared here rather than assumed.
             *
             * a 404 from routing is thrown before the route's middleware group
             * runs, so HandleInertiaRequests never shares anything for it —
             * which left the error page rendering inside a portal shell with no
             * village name in the header and an empty address, phone and email
             * in the footer. a 403 does not have the problem (the middleware
             * ran, then the policy refused), but sharing unconditionally costs
             * one cached settings read and makes both paths identical.
             */
            Inertia::share([
                'village' => fn (): array => Setting::get('village_identity'),
                'auth' => [
                    'user' => $request->user(),
                    'permissions' => null,
                ],
            ]);

            return Inertia::render('errors/Error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
