<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\User;
use App\Support\Auth\WordPressPassword;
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
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::authenticateUsing($this->authenticate(...));
    }

    /**
     * Login por e-mail ou nome de usuário, aceitando senhas importadas do WordPress.
     */
    private function authenticate(Request $request): ?User
    {
        $login = Str::lower(trim((string) $request->input(Fortify::username())));
        $password = (string) $request->input('password');

        if ($login === '' || $password === '') {
            return null;
        }

        $user = User::query()
            ->whereRaw('lower(email) = ?', [$login])
            ->orWhereRaw('lower(username) = ?', [$login])
            ->first();

        if (! $user) {
            return null;
        }

        if (WordPressPassword::isLegacyHash($user->password)) {
            if (! WordPressPassword::check($password, $user->password)) {
                return null;
            }

            // Converte para o hash do Laravel (o cast "hashed" do model faz o bcrypt).
            $user->forceFill(['password' => $password])->save();

            return $user;
        }

        return Hash::check($password, $user->password) ? $user : null;
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
            'googleLogin' => GoogleAuthController::enabled(),
            'googleError' => $request->session()->get('google_error'),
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
            'googleLogin' => GoogleAuthController::enabled(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        // Conta do Google pode confirmar pelo Google; se ainda não tem senha, só por ele.
        Fortify::confirmPasswordView(fn (Request $request) => Inertia::render('auth/ConfirmPassword', [
            'hasPassword' => $request->user() instanceof User ? $request->user()->hasPassword() : true,
            'googleConfirm' => $request->user() instanceof User && $request->user()->canConfirmWithGoogle(),
            'googleError' => $request->session()->get('google_error'),
        ]));
    }

    /**
     * Configure rate limiting.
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
    }
}
