<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * baseline response hardening (owasp asvs 4.0 §14.4, srs nf-07/nf-10).
 */
final class AddSecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(self), microphone=(), camera=(self), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'X-Permitted-Cross-Domain-Policies' => 'none',
        ];

        /*
         * no csp while `npm run dev` is running.
         *
         * the vite dev server loads modules from its own origin and injects an
         * inline bootstrap script, so a policy loose enough for it would need
         * `unsafe-inline` and a cross-origin script source — which is to say,
         * it would not be the policy that ships, and testing it would prove
         * nothing. worse, vite binds to whatever localhost resolves to, and an
         * ipv6 literal like `http://[::1]:5173` is not a valid csp source at
         * all: browsers drop the whole source silently and then block every
         * module, leaving a blank page and a console full of violations.
         *
         * so the strict policy applies whenever the app serves built assets —
         * every deployment, and any local run without the dev server — and is
         * simply absent while hot reloading.
         */
        if (! Vite::isRunningHot()) {
            $headers['Content-Security-Policy'] = $this->contentSecurityPolicy();
        }

        // hsts only makes sense once the site is actually served over tls.
        if ($request->secure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value, false);
        }

        return $response;
    }

    /**
     * what this origin is allowed to load, and from where.
     *
     * the second line of defence behind output escaping: if markup ever does
     * get injected — through an upload served back, a template, a rendered
     * field — the browser still refuses to run script that did not come from
     * this origin. everything the app needs is served from here; the one
     * exception is the village map, which google renders inside its own frame.
     *
     * inline styles are allowed because the document carries a small style
     * block that paints the background before the stylesheet arrives; inline
     * *script* is not, which is the part that matters. the page data inertia
     * embeds is `type="application/json"`, which a browser never executes.
     */
    private function contentSecurityPolicy(): string
    {
        return implode('; ', [
            "default-src 'self'",
            // no 'unsafe-inline': the page data inertia embeds is
            // `type="application/json"`, which a browser never executes.
            "script-src 'self'",
            // data: covers the qr code when it is rendered as a data uri.
            "img-src 'self' data:",
            // the document carries a small style block that paints the
            // background before the stylesheet arrives.
            "style-src 'self' 'unsafe-inline'",
            "font-src 'self'",
            "connect-src 'self'",
            // the embedded village map, the one thing served from elsewhere.
            'frame-src https://www.google.com',
            // same intent as X-Frame-Options, for browsers that read this one.
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }
}
