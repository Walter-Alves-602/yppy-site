<?php

namespace App\Support;

use App\Models\Work;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

/**
 * Modo Infantil: o responsável ativa no aparelho com um código de 4 dígitos.
 * Enquanto ativo, o servidor só entrega a Área infantil e as obras dela
 * (middleware EnforceKidsMode); para sair, só com o código.
 *
 * O código fica num cookie criptografado (só o hash), então não há conta envolvida.
 * Limite honesto: apagar os dados do navegador desliga a trava (ver controles do aparelho).
 */
final class KidsMode
{
    public const COOKIE = 'yppy_modo_infantil';

    /** Rotas liberadas com o modo ligado (obra e capítulo só se forem da área infantil). */
    public const ALLOWED_ROUTES = ['catalog.kids', 'kids.exit.show', 'kids.exit', 'works.show', 'chapters.show', 'robots'];

    public static function active(Request $request): bool
    {
        return is_string($request->cookie(self::COOKIE)) && $request->cookie(self::COOKIE) !== '';
    }

    public static function activate(string $pin): SymfonyCookie
    {
        // Dura até o responsável sair com o código (5 anos).
        return Cookie::make(self::COOKIE, Hash::make($pin), 60 * 24 * 365 * 5, httpOnly: true, sameSite: 'lax');
    }

    public static function deactivate(): SymfonyCookie
    {
        return Cookie::forget(self::COOKIE);
    }

    public static function pinMatches(Request $request, string $pin): bool
    {
        $hash = $request->cookie(self::COOKIE);

        return is_string($hash) && Hash::check($pin, $hash);
    }

    /** Obra que pode ser aberta no Modo Infantil. */
    public static function allowsWork(?Work $work): bool
    {
        return $work !== null && $work->is_kids && $work->age_rating === 'L' && $work->isPublished();
    }
}
