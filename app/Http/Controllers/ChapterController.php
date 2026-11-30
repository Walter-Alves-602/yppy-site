<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommentResource;
use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Models\Work;
use App\Support\Curation;
use App\Support\ReadingStats;
use App\Support\Recommendations;
use App\Support\Seo;
use App\Support\ShareLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ChapterController extends Controller
{
    /** Sessão em que o leitor confirmou ter 18 anos ou mais. */
    public const ADULT_CONFIRMED = 'age_confirmed_18';

    /**
     * Obras 18+: o leitor confirma a idade antes de receber as páginas
     * (vale para a sessão). Classificações até 16 só informam, não bloqueiam.
     */
    public function confirmAge(Request $request): RedirectResponse
    {
        $request->session()->put(self::ADULT_CONFIRMED, true);

        return back();
    }

    /**
     * Leitor: /leronline/{obra}/{capitulo} (mesma URL do site antigo).
     */
    public function show(Request $request, Work $work, Chapter $chapter): Response|RedirectResponse
    {
        abort_unless(Gate::allows('view', $work) && Gate::allows('view', $chapter), 404);

        // Veio de um link compartilhado (?ref=): credita quem compartilhou e limpa a URL.
        if ($redirect = ShareLinks::handle($request, $work)) {
            return $redirect;
        }

        $chapter->load([
            'pages',
            'comments' => fn ($q) => $q->approved()->whereNull('parent_id')->latest()->withMyReport($request->user())
                ->with(['user', 'replies' => fn ($r) => $r->approved()->withMyReport($request->user())->with('user')]),
        ]);

        // Lista para navegação: só capítulos públicos (a prévia do capítulo atual entra mesmo se não estiver).
        $chapters = $work->chapters()->published()->get(['id', 'work_id', 'slug', 'number', 'title', 'position']);
        if (! $chapters->contains('id', $chapter->id)) {
            $chapters = $chapters->push($chapter)->sortBy('position')->values();
        }
        $index = $chapters->search(fn (Chapter $c) => $c->id === $chapter->id);
        $link = fn (?Chapter $c) => $c ? ['title' => $c->displayTitle(), 'url' => route('chapters.show', [$work, $c])] : null;

        // 18+ sem confirmação de idade: as páginas nem saem do servidor.
        $ageGate = $work->age_rating === '18' && ! $request->session()->get(self::ADULT_CONFIRMED);

        // Leitura válida (regras em ReadingStats): total + agregado diário do ranking semanal.
        if (! $ageGate) {
            ReadingStats::record($request, $work, $chapter);
        }

        if (! $ageGate && ($user = $request->user())) {
            // Histórico para as recomendações "Para você" (só capítulos publicados).
            if ($chapter->isPublished() && $work->isPublished()) {
                Recommendations::record($user, $work->id, $chapter->id);
            }
            $user->readingProgress()->updateOrCreate(
                ['work_id' => $work->id],
                ['chapter_id' => $chapter->id, 'page' => 1, 'read_at' => now()],
            );
        }

        return Inertia::render('public/chapters/Read', [
            'work' => [
                'slug' => $work->slug,
                'title' => $work->title,
                'url' => route('works.show', $work),
            ],
            'chapter' => [
                'slug' => $chapter->slug,
                'title' => $chapter->displayTitle(),
                'warning' => $chapter->warning,
                'isPublished' => $chapter->isPublished(),
                'reviewStatus' => $chapter->review_status->label(),
            ],
            'rating' => $work->age_rating ? [
                'value' => $work->age_rating,
                'label' => Curation::AGE_RATINGS[$work->age_rating] ?? $work->age_rating,
                'reason' => $work->age_rating_reason,
            ] : null,
            'ageGate' => $ageGate,
            'confirmAgeUrl' => route('age.confirm'),
            'pages' => $ageGate ? [] : $chapter->pages->map(fn (ChapterPage $p) => [
                'position' => $p->position,
                'url' => $p->url(),
                'width' => $p->width,
                'height' => $p->height,
            ]),
            'chapters' => $chapters->map(fn (Chapter $c) => [
                'title' => $c->displayTitle(),
                'url' => route('chapters.show', [$work, $c]),
                'current' => $c->id === $chapter->id,
            ]),
            'previous' => $link($chapters->get($index - 1)),
            'next' => $link($chapters->get($index + 1)),
            'comments' => CommentResource::collection($chapter->comments)->resolve($request),
            'interaction' => [
                'canInteract' => $chapter->isPublished() && $work->isPublished() && $request->user()?->hasVerifiedEmail(),
                'isGuest' => $request->user() === null,
                'commentUrl' => route('chapters.comments.store', [$work, $chapter]),
            ],
            'like' => [
                'url' => route('chapters.like', [$work, $chapter]),
                'count' => DB::table('chapter_likes')->where('chapter_id', $chapter->id)->count(),
                'liked' => $request->user() !== null
                    && DB::table('chapter_likes')->where('chapter_id', $chapter->id)->where('user_id', $request->user()->id)->exists(),
            ],
            'shareUrl' => $chapter->isPublished() && $work->isPublished()
                ? ShareLinks::urlFor($request->user(), route('chapters.show', [$work, $chapter]))
                : null,
        ])->withViewData(['seo' => new Seo(
            title: "{$chapter->displayTitle()} - {$work->title}",
            description: $work->seoDescription(),
            // Prévia de link: capa em JPEG (WhatsApp não mostra WebP; nunca expõe páginas de obra 18+).
            image: $work->shareImageUrl(),
            url: route('chapters.show', [$work, $chapter]),
            type: 'article',
            index: $chapter->isPublished() && $work->isPublished(),
        )]);
    }
}
