<?php

namespace App\Http\Middleware;

use App\Models\Work;
use App\Support\KidsMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Com o Modo Infantil ligado, qualquer endereço fora da Área infantil volta para ela.
 * A trava é aplicada aqui no servidor, não só escondida na tela.
 */
class EnforceKidsMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! KidsMode::active($request)) {
            return $next($request);
        }

        $route = $request->route();
        $name = $route?->getName();
        $allowed = $name !== null && in_array($name, KidsMode::ALLOWED_ROUTES, true);

        // Obra e capítulo: só os da área infantil.
        if ($allowed && in_array($name, ['works.show', 'chapters.show'], true)) {
            // Roda antes do login (e da troca do slug pelo model), então busca a obra pelo slug.
            $param = $route->parameter('work');
            $work = match (true) {
                $param instanceof Work => $param,
                is_string($param) => Work::where('slug', $param)->first(),
                default => null,
            };
            $allowed = KidsMode::allowsWork($work);
        }

        // Só leitura: nada de comentar, curtir, entrar na conta etc.
        if ($allowed && ! $request->isMethod('GET') && $name !== 'kids.exit') {
            $allowed = false;
        }

        return $allowed ? $next($request) : redirect()->route('catalog.kids');
    }
}
