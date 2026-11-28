<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Redirect;
use App\Support\HtmlSanitizer;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    /**
     * Rota de último recurso (só roda quando nenhuma outra rota casa):
     * página institucional na mesma URL do site antigo (/sobre, /colabore-com-a-yppy...),
     * senão um redirecionamento cadastrado, senão 404.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $slug = trim($request->path(), '/');
        $page = preg_match('/^[a-z0-9-]+$/', $slug)
            ? Page::published()->where('slug', $slug)->first()
            : null;

        if (! $page) {
            return $this->redirectOrFail($request);
        }

        $body = (new HtmlSanitizer(parse_url((string) config('app.url'), PHP_URL_HOST) ?: null))->clean($page->body);

        return Inertia::render('public/pages/Show', [
            'page' => [
                'slug' => $page->slug,
                'title' => $page->title,
                // Já sanitizado (lista de permissões): seguro para v-html.
                'body' => $body,
            ],
        ])->withViewData(['seo' => new Seo(
            title: $page->seo_title ?: $page->title,
            description: $page->seo_description ?: str(strip_tags($body))->squish()->limit(160)->toString(),
            url: url($page->slug),
        )]);
    }

    /**
     * URLs antigas do WordPress cadastradas em "redirects" (com ou sem barra final).
     */
    public function redirectOrFail(Request $request): RedirectResponse
    {
        $path = '/'.trim($request->path(), '/');

        $redirect = Redirect::query()
            ->whereIn('from_path', [$path, "{$path}/"])
            ->first();

        if ($redirect === null) {
            abort(404);
        }

        $redirect->increment('hits', 1, ['last_hit_at' => now()]);

        return redirect($redirect->to_path, in_array($redirect->status_code, [301, 302, 307, 308], true) ? $redirect->status_code : 301);
    }
}
