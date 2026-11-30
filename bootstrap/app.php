<?php

use App\Http\Middleware\EnforceKidsMode;
use App\Http\Middleware\EnsureCanUsePanel;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\NotFoundArt;
use App\Support\Seo;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // A trava do Modo Infantil vem antes do login: /settings, /admin etc. voltam para a área infantil.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EnforceKidsMode::class);

        $middleware->alias([
            'painel' => EnsureCanUsePanel::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            EnforceKidsMode::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Páginas de erro com a marca. Em desenvolvimento, 500 continua mostrando o erro detalhado.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            $branded = [403, 404, 429, 503, ...(app()->hasDebugModeEnabled() ? [] : [500])];

            if (in_array($status, $branded, true) && ! $request->expectsJson() && $request->isMethod('GET')) {
                return Inertia::render('public/Error', [
                    'status' => $status,
                    // 404: quadro sorteado de uma obra licenciada (nunca derruba a página de erro).
                    'art' => $status === 404 ? rescue(fn () => NotFoundArt::random(), null, false) : null,
                ])
                    ->withViewData(['seo' => new Seo(title: $status === 404 ? 'Página não encontrada' : 'Erro', index: false)])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            // Sessão expirada num formulário: volta para a página com aviso em vez da tela 419.
            if ($status === 419) {
                return back()->withErrors(['session' => 'Sua sessão expirou. Tente de novo.']);
            }

            return $response;
        });
    })->create();
