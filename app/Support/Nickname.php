<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Regra do apelido (nick): 3 a 30 caracteres, letras (maiúsculas ou minúsculas, sem acento),
 * números, ponto e sublinhado. É mostrado como a pessoa escreveu, mas comparado sem
 * diferenciar maiúsculas: "AnaDesenha" e "anadesenha" são o mesmo apelido.
 */
final class Nickname
{
    public const PATTERN = '/^[A-Za-z0-9_.]{3,30}$/';

    /** Já existe esse apelido (ignorando maiúsculas) em outra conta? */
    public static function taken(string $nick, ?int $ignoreUserId = null): bool
    {
        return User::query()
            ->whereRaw('lower(username) = ?', [Str::lower($nick)])
            ->when($ignoreUserId, fn ($q, int $id) => $q->whereKeyNot($id))
            ->exists();
    }

    /** Conta pelo apelido, sem diferenciar maiúsculas. */
    public static function find(string $nick): ?User
    {
        return User::query()->whereRaw('lower(username) = ?', [Str::lower(ltrim(trim($nick), '@'))])->first();
    }

    /**
     * Converte um login antigo (ex.: do WordPress) para a regra do apelido, mantendo as maiúsculas.
     * Retorna null quando não dá para aproveitar (e-mail, curto demais etc.).
     */
    public static function fromLegacy(?string $login): ?string
    {
        $login = trim((string) $login);
        if ($login === '' || str_contains($login, '@')) {
            return null;
        }
        if (preg_match(self::PATTERN, $login)) {
            return $login;
        }

        $nick = (string) preg_replace('/[^A-Za-z0-9_.]+/', '_', Str::ascii($login));
        $nick = trim((string) preg_replace('/_{2,}/', '_', $nick), '_.');
        $nick = Str::limit($nick, 30, '');

        return preg_match(self::PATTERN, $nick) ? $nick : null;
    }
}
