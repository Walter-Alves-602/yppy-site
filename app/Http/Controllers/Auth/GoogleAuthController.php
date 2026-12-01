<?php

namespace App\Http\Controllers\Auth;

use App\Concerns\ProfileValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Login com o Google (Laravel Socialite).
 *
 * - Conta Google já ligada → entra.
 * - E-mail já cadastrado (inclusive contas vindas do WordPress) → liga a conta Google e entra.
 *   Seguro porque só aceitamos e-mails que o próprio Google confirmou.
 * - Pessoa nova → pede a data de nascimento antes de criar a conta (idade mínima, como no cadastro).
 * - Quem tem verificação em duas etapas continua passando por ela.
 */
class GoogleAuthController extends Controller
{
    use ProfileValidationRules;

    private const SIGNUP_SESSION = 'google_signup';

    private const CONFIRM_SESSION = 'google_confirm';

    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): SymfonyRedirect
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')->redirect();
    }

    /**
     * Já logado: confirma a identidade pelo Google em vez da senha (áreas protegidas,
     * como a página de segurança). Essencial para contas criadas pelo Google, que não têm senha.
     */
    public function confirm(Request $request): SymfonyRedirect|RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        /** @var User $user */
        $user = $request->user();
        if (! $user->canConfirmWithGoogle()) {
            return redirect()->route('password.confirm');
        }

        $request->session()->put(self::CONFIRM_SESSION, true);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        $confirming = (bool) $request->session()->pull(self::CONFIRM_SESSION, false) && $request->user() !== null;

        // A pessoa cancelou na tela do Google.
        if ($request->filled('error')) {
            return $confirming
                ? $this->failConfirm('A confirmação com o Google foi cancelada.')
                : $this->fail('O login com o Google foi cancelado.');
        }

        try {
            /** @var GoogleUser $google */
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $confirming
                ? $this->failConfirm('Não foi possível confirmar com o Google. Tente de novo.')
                : $this->fail('Não foi possível entrar com o Google. Tente de novo.');
        }

        if ($confirming) {
            /** @var User $user */
            $user = $request->user();
            if ((string) $google->getId() !== (string) ($user->getAttributes()['google_id'] ?? '')) {
                return $this->failConfirm('Essa não é a conta Google ligada ao seu perfil.');
            }

            $request->session()->passwordConfirmed();

            return redirect()->intended(route('security.edit'));
        }

        // Já logado e sem confirmação pendente: nada a fazer.
        if ($request->user() !== null) {
            return redirect()->to(config('fortify.home'));
        }

        $email = Str::lower(trim((string) $google->getEmail()));
        if ($email === '' || ($google->user['email_verified'] ?? false) !== true) {
            return $this->fail('Sua conta Google não tem um e-mail confirmado.');
        }

        $googleId = (string) $google->getId();
        $user = User::where('google_id', $googleId)->first()
            ?? User::whereRaw('lower(email) = ?', [$email])->first();

        if ($user) {
            $this->link($user, $googleId);

            return $this->login($request, $user);
        }

        $request->session()->put(self::SIGNUP_SESSION, [
            'id' => $googleId,
            'email' => $email,
            'name' => (string) ($google->getName() ?: Str::before($email, '@')),
        ]);

        return redirect()->route('google.complete');
    }

    /** Primeiro acesso com o Google: falta só a data de nascimento. */
    public function complete(Request $request): Response|RedirectResponse
    {
        $signup = $request->session()->get(self::SIGNUP_SESSION);
        if (! is_array($signup)) {
            return redirect()->route('login');
        }

        return Inertia::render('auth/GoogleComplete', [
            'name' => $signup['name'],
            'email' => $signup['email'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $signup = $request->session()->get(self::SIGNUP_SESSION);
        if (! is_array($signup)) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => $this->nameRules(),
            'birth_date' => $this->birthDateRules(),
        ], $this->birthDateMessages(), ['name' => 'nome', 'birth_date' => 'data de nascimento']);

        $request->session()->forget(self::SIGNUP_SESSION);

        // O e-mail pode ter sido cadastrado enquanto a pessoa preenchia o formulário.
        $user = User::whereRaw('lower(email) = ?', [$signup['email']])->first();
        if (! $user) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $signup['email'],
                'birth_date' => $data['birth_date'],
                // Senha aleatória: quem quiser entrar também com senha usa "Esqueceu a senha?".
                'password' => Str::password(40),
            ]);
            // Ninguém conhece essa senha: a pessoa confirma a identidade pelo Google e pode criar uma.
            $user->forceFill(['has_password' => false])->save();
        }
        $this->link($user, $signup['id']);

        return $this->login($request, $user);
    }

    private function link(User $user, string $googleId): void
    {
        $user->forceFill([
            'google_id' => $googleId,
            // O Google já confirmou que o e-mail é dessa pessoa.
            'email_verified_at' => ($user->getAttributes()['email_verified_at'] ?? null) ?: now(),
        ])->save();
    }

    private function login(Request $request, User $user): RedirectResponse
    {
        if (Features::enabled(Features::twoFactorAuthentication()) && ($user->getAttributes()['two_factor_confirmed_at'] ?? null) !== null) {
            // Mesmo caminho do login com senha: o Fortify pede o código de 6 dígitos.
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => true]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(config('fortify.home'));
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('google_error', $message);
    }

    private function failConfirm(string $message): RedirectResponse
    {
        return redirect()->route('password.confirm')->with('google_error', $message);
    }
}
