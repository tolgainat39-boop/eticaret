<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Middleware\RequireStaffTwoFactor;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses\TwoFactorLoginResponse;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TwoFactorLoginResponseContract::class, fn () => new class extends TwoFactorLoginResponse
        {
            public function toResponse($request)
            {
                $user = $request->user();
                if ($user instanceof User) {
                    $request->session()->put('two_factor_proof', RequireStaffTwoFactor::proof($user));
                }

                return parent::toResponse($request);
            }
        });
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn () => view('auth.form', ['screen' => 'login']));
        Fortify::registerView(fn () => view('auth.form', ['screen' => 'register']));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.form', ['screen' => 'forgot']));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.form', ['screen' => 'reset', 'token' => $request->route('token')]));
        Fortify::verifyEmailView(fn () => view('auth.verify'));
        Fortify::confirmPasswordView(fn () => view('auth.form', ['screen' => 'confirm']));
        Fortify::twoFactorChallengeView(fn () => view('auth.challenge'));

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(30)->by($request->ip()),
            Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request)),
        ]);
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by((string) $request->session()->get('login.id', $request->ip())));
    }
}
