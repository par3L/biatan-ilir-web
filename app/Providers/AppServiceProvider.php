<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiters();
    }

    /**
     * Rate limiters for the JSON API (SRS NF-02, NF-10).
     */
    protected function configureRateLimiters(): void
    {
        // General API traffic: per authenticated token, otherwise per IP.
        RateLimiter::for('api', fn (Request $request): Limit => $request->user()
            ? Limit::perMinute(120)->by('user:'.$request->user()->id)
            : Limit::perMinute(60)->by('ip:'.$request->ip()));

        // Token issuance is a credential check, so it is throttled hard.
        RateLimiter::for('api-token', fn (Request $request): Limit => Limit::perMinute(6)
            ->by('token:'.$request->ip()));

        // Public letter verification takes an unguessable token; keep it modest.
        RateLimiter::for('api-verify', fn (Request $request): Limit => Limit::perMinute(30)
            ->by('verify:'.$request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Dates are written out in Indonesian throughout: "21 Juli 2026" (NF-22).
        Carbon::setLocale(config('app.locale'));

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // HTTPS is mandatory in production (SRS NF-07).
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
