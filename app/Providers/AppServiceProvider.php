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
     * register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiters();
    }

    /**
     * rate limiters for the json api (srs nf-02, nf-10).
     */
    protected function configureRateLimiters(): void
    {
        // general api traffic: per authenticated token, otherwise per ip.
        RateLimiter::for('api', fn (Request $request): Limit => $request->user()
            ? Limit::perMinute(120)->by('user:'.$request->user()->id)
            : Limit::perMinute(60)->by('ip:'.$request->ip()));

        // token issuance is a credential check, so it is throttled hard.
        RateLimiter::for('api-token', fn (Request $request): Limit => Limit::perMinute(6)
            ->by('token:'.$request->ip()));

        // public letter verification takes an unguessable token; keep it modest.
        RateLimiter::for('api-verify', fn (Request $request): Limit => Limit::perMinute(30)
            ->by('verify:'.$request->ip()));
    }

    /**
     * configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // dates are written out in indonesian throughout: "21 juli 2026" (nf-22).
        Carbon::setLocale(config('app.locale'));

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // https is mandatory in production (srs nf-07).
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
