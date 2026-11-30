<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas institucionais (equipe). O texto é salvo já sanitizado.
 */
class PageController extends Controller
{
    /**
     * Endereços que já são do sistema: uma página com esse nome nunca apareceria
     * (as rotas reais vêm antes) e confundiria a equipe.
     */
    public const RESERVED = ['admin', 'leronline', 'infantil', 'autores', 'quero-ser-autor', 'escritores', 'ilustradores', 'generos', 'confirmar-idade', 'contato', 'login', 'logout', 'register', 'dashboard', 'settings',
        'forgot-password', 'reset-password', 'email', 'user', 'two-factor-challenge', 'storage', 'build', 'up'];

    public function index(): Response
    {
        return Inertia::render('admin/pages/Index', [
            'pages' => Page::orderBy('title')->get()->map(fn (Page $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'published' => $p->published_at !== null && $p->published_at->isPast(),
                'url' => url($p->slug),
                'updatedAt' => $p->updated_at?->toIso8601String(),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/pages/Form', ['page' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $page = new Page;
        $this->save($request, $page);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Página criada.']);

        return to_route('admin.pages.edit', $page);
    }

    public function edit(Page $page): Response
    {
        return Inertia::render('admin/pages/Form', [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'body' => $page->body ?? '',
                'published' => $page->published_at !== null,
                'seo_title' => $page->seo_title,
                'seo_description' => $page->seo_description,
                'url' => url($page->slug),
            ],
        ]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $this->save($request, $page);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Página salva.']);

        return back();
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Página apagada.']);

        return to_route('admin.pages.index');
    }

    private function save(Request $request, Page $page): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED), Rule::unique('pages', 'slug')->ignore($page->id)],
            'body' => ['nullable', 'string', 'max:200000'],
            'published' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ], ['slug.not_in' => 'Este endereço já é usado pelo site. Escolha outro.'], ['title' => 'título', 'slug' => 'endereço', 'body' => 'texto']);

        $page->fill([
            'title' => $data['title'],
            'slug' => $data['slug'],
            'body' => (new HtmlSanitizer(parse_url((string) config('app.url'), PHP_URL_HOST) ?: null))->clean($data['body'] ?? ''),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'published_at' => ($data['published'] ?? false) ? ($page->published_at ?? now()) : null,
        ])->save();
    }
}
