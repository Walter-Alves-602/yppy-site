<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkCardResource;
use App\Models\Creator;
use App\Models\Work;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Páginas públicas dos autores (produtores): /autores e /autores/{slug}.
 * Só aparece quem tem pelo menos uma obra publicada.
 */
class CreatorController extends Controller
{
    public function index(): Response
    {
        $creators = Creator::query()
            ->whereHas('works', fn (Builder $w) => $w->published())
            // distinct: a mesma pessoa pode aparecer duas vezes na obra (roteiro e arte).
            ->withCount(['works' => fn (Builder $w) => $w->published()->select(DB::raw('count(distinct works.id)'))])
            ->orderBy('name')
            ->get();

        return Inertia::render('public/creators/Index', [
            'creators' => $creators->map(fn (Creator $c) => [
                'name' => $c->name,
                'url' => route('creators.show', $c),
                'photo' => $c->photoUrl(200),
                'affiliation' => $c->affiliation,
                'works' => $c->works_count,
            ]),
        ])->withViewData(['seo' => new Seo(
            title: 'Autores',
            description: 'Conheça as autoras, autores e artistas que publicam quadrinhos na Yppy.',
            url: route('creators.index'),
        )]);
    }

    public function show(Request $request, Creator $creator): Response
    {
        $credits = $creator->works()
            ->published()
            ->with('style')
            ->orderByDesc('last_chapter_at')
            ->orderByDesc('published_at')
            ->get();

        // Sem obra publicada: não expõe cadastros de autores em análise.
        abort_if($credits->isEmpty(), 404);

        // A mesma pessoa pode ter várias funções numa obra (roteiro e arte): uma linha por obra.
        $works = $credits->unique('id')->values()->map(fn (Work $w) => WorkCardResource::make($w)->resolve($request) + [
            'roles' => $credits->where('id', $w->id)
                ->pluck('pivot.role')
                ->unique()
                ->sortBy(fn (string $role) => array_search($role, array_keys(Creator::ROLES), true))
                ->map(fn (string $role) => Creator::ROLES[$role] ?? $role)
                ->values()->all(),
        ]);

        return Inertia::render('public/creators/Show', [
            'creator' => [
                'name' => $creator->name,
                'bio' => $creator->bio,
                'affiliation' => $creator->affiliation,
                'photo' => $creator->photoUrl(),
                'links' => collect($creator->links ?? [])
                    ->map(fn (string $url, string $key) => ['label' => $key === 'instagram' ? 'Instagram' : 'Site', 'url' => $url])
                    ->values(),
            ],
            'works' => $works,
        ])->withViewData(['seo' => new Seo(
            title: $creator->name,
            description: $creator->bio
                ? str($creator->bio)->squish()->limit(160)->toString()
                : "Quadrinhos de {$creator->name} para ler online na Yppy.",
            image: $creator->photoUrl(),
            url: route('creators.show', $creator),
            type: 'profile',
        )]);
    }

    /**
     * URLs do site antigo (Madara): /escritores/{slug} e /ilustradores/{slug}.
     */
    public function legacy(string $slug): RedirectResponse
    {
        $creator = Creator::where('slug', $slug)->first();

        return redirect()->to($creator ? route('creators.show', $creator) : route('creators.index'), 301);
    }
}
