<?php

namespace App\Http\Controllers;

use App\Enums\WorkStatus;
use App\Http\Resources\WorkCardResource;
use App\Models\Genre;
use App\Models\Work;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    /** Ordenações oferecidas no catálogo (chave na URL => rótulo). */
    public const SORTS = [
        'atualizadas' => 'Mais recentes',
        'populares' => 'Mais lidas',
        'nota' => 'Melhor avaliadas',
        'az' => 'Título (A–Z)',
    ];

    /**
     * Catálogo "Ler online": /leronline?q=&genero=&status=&ordem=
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'genero' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(WorkStatus::class)],
            'ordem' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ]);
        $sort = $filters['ordem'] ?? 'atualizadas';

        $works = Work::query()
            ->published()
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('alternative_title', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->when($filters['genero'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('genres', fn (Builder $g) => $g->where('slug', $slug)))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->tap(fn (Builder $q) => match ($sort) {
                'populares' => $q->orderByDesc('views_count'),
                'nota' => $q->orderByDesc('rating_avg')->orderByDesc('rating_count'),
                'az' => $q->orderBy('title'),
                default => $q->orderByDesc('last_chapter_at')->orderByDesc('published_at'),
            })
            ->orderBy('id')
            ->paginate(24)
            ->withQueryString();

        // Só gêneros que têm alguma obra publicada.
        $genres = Genre::query()
            ->whereHas('works', fn (Builder $w) => $w->published())
            ->orderBy('name')
            ->get(['slug', 'name']);

        return Inertia::render('public/catalog/Index', [
            'works' => WorkCardResource::collection($works->getCollection())->resolve($request),
            'pagination' => [
                'currentPage' => $works->currentPage(),
                'lastPage' => $works->lastPage(),
                'total' => $works->total(),
                'previousUrl' => $works->previousPageUrl(),
                'nextUrl' => $works->nextPageUrl(),
            ],
            'filters' => [
                'q' => $filters['q'] ?? '',
                'genero' => $filters['genero'] ?? '',
                'status' => $filters['status'] ?? '',
                'ordem' => $sort,
            ],
            'genres' => $genres,
            'statuses' => collect(WorkStatus::cases())->map(fn (WorkStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
            'sorts' => collect(self::SORTS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
        ])->withViewData(['seo' => new Seo(
            title: 'Ler online',
            description: 'Leia online os quadrinhos da Yppy Productions: histórias autorais de novos e experientes talentos brasileiros.',
            url: route('catalog'),
            // Página filtrada/paginada não precisa ser indexada como página própria.
            index: array_filter($filters) === [] && $works->currentPage() === 1,
        )]);
    }
}
