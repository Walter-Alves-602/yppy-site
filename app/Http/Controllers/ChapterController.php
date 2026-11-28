<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommentResource;
use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Models\Work;
use App\Support\Curation;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function show(Request $request, Work $work, Chapter $chapter): Response
    {
        abort_unless(Gate::allows('view', $work) && Gate::allows('view', $chapter), 404);

        $chapter->load([
            'pages',
            'comments' => fn ($q) => $q->approved()->whereNull('parent_id')->latest()
                ->with(['user', 'replies' => fn ($r) => $r->approved()->with('user')]),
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

        // Leituras: conta uma vez por capítulo por sessão (recarregar não infla), só do conteúdo publicado.
        $viewedKey = "viewed_chapters.{$chapter->id}";
        if (! $ageGate && $chapter->isPublished() && ! $request->session()->has($viewedKey)) {
            $request->session()->put($viewedKey, true);
            $chapter->increment('views_count');
            $work->increment('views_count');
        }

        if (! $ageGate && ($user = $request->user())) {
            $user->readingProgress()->updateOrCreate(
                ['work_id' => $work->id],
                ['chapter_id' => $chapter->id, 'page' => 1, 'read_at' => now()],
            );
        }

        $cover = $work->coverUrl();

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
        ])->withViewData(['seo' => new Seo(
            title: "{$chapter->displayTitle()} - {$work->title}",
            description: $work->seoDescription(),
            // Obra 18+ não expõe páginas na prévia de compartilhamento.
            image: $work->age_rating === '18' ? $cover : ($chapter->pages->first()?->url() ?? $cover),
            url: route('chapters.show', [$work, $chapter]),
            type: 'article',
            index: $chapter->isPublished() && $work->isPublished(),
        )]);
    }
}
