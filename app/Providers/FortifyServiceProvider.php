<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        $this->configureActions();
        $this->configureAuthentication();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * resolve a sign-in by nik (citizens) or username (staff), never e-mail.
     *
     * one field on the form accepts both. the two identifier shapes cannot
     * overlap — a nik is exactly sixteen digits and a username must begin with a
     * letter ({@see User::USERNAME_REGEX}) — so the input is classified rather
     * than guessed, and one lookup is done, not two.
     *
     * the nik branch cannot use fortify's default `where(username, value)`: nik
     * is encrypted at rest, so the stored ciphertext never equals what was
     * typed. the blind index solves exactly this — `scopeNik()` hashes the input
     * with the same key and matches on `nik_hash`.
     *
     * the identifier is then checked against the account's role. staff sign in
     * by username only and citizens by nik only, so a staff account that still
     * carries a nik cannot be reached through the citizen branch. binding each
     * role to a single identifier keeps one credential per account instead of
     * two independent ways in.
     *
     * returning null lets fortify raise its own failed-login response, so the
     * throttling and the deliberately generic error message stay the
     * framework's — nothing here reveals whether the account exists.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): ?User {
            $identifier = trim((string) $request->input(Fortify::username()));

            if ($identifier === '') {
                return null;
            }

            $isNik = User::looksLikeNik($identifier);

            $user = $isNik
                ? User::query()->nik($identifier)->first()
                : User::query()->username($identifier)->first();

            if ($user === null) {
                return null;
            }

            // staff use a username, citizens use a nik; never the other way.
            if ($user->isStaff() === $isNik) {
                return null;
            }

            return Hash::check((string) $request->input('password'), $user->password)
                ? $user
                : null;
        });
    }

    /**
     * configure fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * configure fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });

        /*
         * a blanket limit across the whole authentication surface, applied via
         * `fortify.middleware`. fortify only ships per-action limiters for
         * login, two-factor and passkeys, which leaves registration, password
         * reset and password-reset-link requests unthrottled — each of them an
         * unauthenticated post that writes rows, stores an uploaded id card, or
         * sends mail. the allowance is deliberately generous so a shared office
         * or village ip is never locked out of ordinary use; the stricter
         * per-action limiters above still apply on top.
         */
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));

        /*
         * resending a verification e-mail sends mail on demand, so it gets a
         * tighter limit of its own (wired through `fortify.limiters.verification`).
         */
        RateLimiter::for('verification', fn (Request $request): Limit => Limit::perMinute(6)
            ->by(($request->user()?->getKey() ?: $request->ip())));
    }
}
