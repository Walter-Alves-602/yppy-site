<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommentResource;
use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Models\Work;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ChapterController extends Controller
{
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

        // Leituras: conta uma vez por capítulo por sessão (recarregar não infla), só do conteúdo publicado.
        $viewedKey = "viewed_chapters.{$chapter->id}";
        if ($chapter->isPublished() && ! $request->session()->has($viewedKey)) {
            $request->session()->put($viewedKey, true);
            $chapter->increment('views_count');
            $work->increment('views_count');
        }

        if ($user = $request->user()) {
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
            'pages' => $chapter->pages->map(fn (ChapterPage $p) => [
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
            image: $chapter->pages->first()?->url() ?? $cover,
            url: route('chapters.show', [$work, $chapter]),
            type: 'article',
            index: $chapter->isPublished() && $work->isPublished(),
        )]);
    }
}
