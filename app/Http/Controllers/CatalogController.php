<?php

namespace App\Http\Controllers;

use App\Enums\WorkLicensing;
use App\Enums\WorkStatus;
use App\Http\Resources\WorkCardResource;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Style;
use App\Models\Tag;
use App\Models\User;
use App\Models\Work;
use App\Support\Curation;
use App\Support\Recommendations;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catálogo "Ler online" (/leronline) e área infantil (/infantil).
 * Filtros combináveis, todos na URL para poder compartilhar.
 */
class CatalogController extends Controller
{
    /** Ordenações oferecidas no catálogo (chave na URL => rótulo). */
    public const SORTS = [
        'atualizadas' => 'Mais recentes',
        'populares' => 'Mais lidas',
        'nota' => 'Melhor avaliadas',
        'az' => 'Título (A–Z)',
    ];

    /** Ordem personalizada (Recommendations). */
    public const FOR_YOU = 'para-voce';

    /** Seções do catálogo pelo vínculo (chave na URL => valor no banco). */
    public const LICENSINGS = [
        'licenciadas' => WorkLicensing::Licensed,
        'independentes' => WorkLicensing::Independent,
    ];

    /** Ordem das classificações, para o filtro "até X anos". */
    private const RATING_ORDER = ['L', '10', '12', '14', '16', '18'];

    public function index(Request $request): Response
    {
        return $this->render($request, kids: false);
    }

    public function kids(Request $request): Response
    {
        return $this->render($request, kids: true);
    }

    private function render(Request $request, bool $kids): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'vinculo' => ['nullable', Rule::in(array_keys(self::LICENSINGS))],
            'estilo' => ['nullable', 'string', 'max:100'],
            'genero' => ['nullable', 'string', 'max:100'],
            'tag' => ['nullable', 'string', 'max:100'],
            'classificacao' => ['nullable', Rule::in(self::RATING_ORDER)],
            'autor' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(WorkStatus::class)],
            'ordem' => ['nullable', Rule::in([...array_keys(self::SORTS), self::FOR_YOU])],
        ]);
        // Na área infantil tudo já é Livre: vínculo e classificação não se aplicam.
        if ($kids) {
            unset($filters['vinculo'], $filters['classificacao']);
        }
        // "Para você": só para quem pode receber recomendações e já leu alguma coisa.
        $user = $request->user();
        $forYou = ! $kids && Recommendations::eligible($user, $request) && Recommendations::history($user) !== [];
        $sort = $filters['ordem'] ?? ($forYou ? self::FOR_YOU : 'atualizadas');
        if ($sort === self::FOR_YOU && ! $forYou) {
            $sort = 'atualizadas';
        }
        $like = fn (string $term) => '%'.addcslashes($term, '%_\\').'%';

        $query = $this->scope($kids)
            ->with('style')
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('title', 'like', $like($term))
                ->orWhere('alternative_title', 'like', $like($term))
                ->orWhereHas('creators', fn (Builder $c) => $c->where('name', 'like', $like($term)))))
            ->when($filters['vinculo'] ?? null, fn (Builder $q, string $v) => $q->where('licensing', self::LICENSINGS[$v]))
            ->when($filters['estilo'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('style', fn (Builder $s) => $s->where('slug', $slug)))
            ->when($filters['genero'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('genres', fn (Builder $g) => $g->where('slug', $slug)))
            ->when($filters['tag'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('tags', fn (Builder $t) => $t->where('slug', $slug)))
            ->when($filters['classificacao'] ?? null, fn (Builder $q, string $max) => $q->whereIn(
                'age_rating', array_slice(self::RATING_ORDER, 0, array_search($max, self::RATING_ORDER, true) + 1),
            ))
            ->when($filters['autor'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('creators', fn (Builder $c) => $c->where('slug', $slug)))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status));

        $works = $sort === self::FOR_YOU && $user
            ? $this->paginateForYou($request, $query, $user)
            : $query
                ->tap(fn (Builder $q) => match ($sort) {
                    'populares' => $q->orderByDesc('views_count'),
                    'nota' => $q->orderByDesc('rating_avg')->orderByDesc('rating_count'),
                    'az' => $q->orderBy('title'),
                    default => $q->orderByDesc('last_chapter_at')->orderByDesc('published_at'),
                })
                ->orderBy('id')
                ->paginate(24)
                ->withQueryString();

        // Opções dos filtros: só o que tem alguma obra publicada nesta área.
        $inScope = fn (Builder $w) => $w->whereIn('works.id', $this->scope($kids)->select('works.id'));
        $options = fn (string $model) => $model::query()->whereHas('works', $inScope)->orderBy('name')->get(['slug', 'name']);

        $usedRatings = $kids ? [] : $this->scope(false)->whereNotNull('age_rating')->distinct()->pluck('age_rating')->all();

        $filled = array_filter($filters);
        unset($filled['ordem']);

        return Inertia::render('public/catalog/Index', [
            'area' => $kids ? 'kids' : 'catalog',
            'baseUrl' => $kids ? route('catalog.kids') : route('catalog'),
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
                'vinculo' => $filters['vinculo'] ?? '',
                'estilo' => $filters['estilo'] ?? '',
                'genero' => $filters['genero'] ?? '',
                'tag' => $filters['tag'] ?? '',
                'classificacao' => $filters['classificacao'] ?? '',
                'autor' => $filters['autor'] ?? '',
                'status' => $filters['status'] ?? '',
                'ordem' => $sort,
            ],
            'options' => [
                'licensings' => [
                    ['value' => 'licenciadas', 'label' => 'Obras licenciadas'],
                    ['value' => 'independentes', 'label' => 'Produção independente'],
                ],
                'styles' => $options(Style::class),
                'genres' => $options(Genre::class),
                'tags' => $options(Tag::class),
                'creators' => $options(Creator::class),
                'ratings' => collect(self::RATING_ORDER)
                    ->filter(fn (string $r) => in_array($r, $usedRatings, true))
                    ->map(fn (string $r) => ['value' => $r, 'label' => $r === 'L' ? 'Livre' : 'Até '.Curation::AGE_RATINGS[$r]])
                    ->values(),
                'statuses' => collect(WorkStatus::cases())->map(fn (WorkStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
                'sorts' => collect($forYou ? [self::FOR_YOU => 'Para você'] + self::SORTS : self::SORTS)
                    ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            ],
            // Logado sem data de nascimento: convida a informar (recomendações são só para 18+).
            'askBirthDate' => ! $kids && $user !== null && $user->age() === null,
        ])->withViewData(['seo' => new Seo(
            title: $kids ? 'Área infantil' : 'Ler online',
            description: $kids
                ? 'Quadrinhos para crianças, com classificação livre, para ler de graça na Yppy.'
                : 'Leia online os quadrinhos da Yppy Productions: histórias autorais de novos e experientes talentos brasileiros.',
            url: $kids ? route('catalog.kids') : route('catalog'),
            // Página filtrada/paginada não precisa ser indexada como página própria.
            index: $filled === [] && $works->currentPage() === 1,
        )]);
    }

    /**
     * Ordena todas as obras do filtro com Recommendations::order e pagina em memória
     * (o catálogo tem dezenas de obras, não milhares).
     *
     * @param  Builder<Work>  $query
     * @return LengthAwarePaginator<int, Work>
     */
    private function paginateForYou(Request $request, Builder $query, User $user): LengthAwarePaginator
    {
        $ordered = Recommendations::order($user, (clone $query)->pluck('works.id')->map(fn ($id) => (int) $id)->all());
        $page = LengthAwarePaginator::resolveCurrentPage();
        $slice = array_slice($ordered, ($page - 1) * 24, 24);
        $models = $query->whereIn('works.id', $slice)->get()->sortBy(fn (Work $w) => array_search($w->id, $slice, true))->values();

        return (new LengthAwarePaginator($models, count($ordered), 24, $page, ['path' => $request->url()]))->withQueryString();
    }

    /**
     * @return Builder<Work>
     */
    private function scope(bool $kids): Builder
    {
        return Work::query()->published()->when($kids, fn (Builder $q) => $q->where('is_kids', true)->where('age_rating', 'L'));
    }
}
