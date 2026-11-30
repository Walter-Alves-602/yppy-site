<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommentResource;
use App\Models\Chapter;
use App\Models\Creator;
use App\Models\Work;
use App\Support\Seo;
use App\Support\ShareLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkController extends Controller
{
    /**
     * Página da obra: /leronline/{obra} (mesma URL do site antigo).
     */
    public function show(Request $request, Work $work): Response|RedirectResponse
    {
        // Não publicada: 404 para o público (não revela que existe); autor e equipe veem a prévia.
        abort_unless(Gate::allows('view', $work), 404);

        // Veio de um link compartilhado (?ref=): credita quem compartilhou e limpa a URL.
        if ($redirect = ShareLinks::handle($request, $work)) {
            return $redirect;
        }

        $work->load([
            'style',
            'creators',
            'genres',
            'tags',
            'links',
            'chapters' => fn ($q) => $q->published(),
            'comments' => fn ($q) => $q->approved()->whereNull('parent_id')->latest()->withMyReport($request->user())
                ->with(['user', 'replies' => fn ($r) => $r->approved()->withMyReport($request->user())->with('user')]),
        ]);

        $user = $request->user();
        $progress = $user?->readingProgress()->where('work_id', $work->id)->with('chapter')->first();
        $firstChapter = $work->chapters->first();
        $chapterUrl = fn (Chapter $c) => route('chapters.show', [$work, $c]);

        return Inertia::render('public/works/Show', [
            'work' => [
                'slug' => $work->slug,
                'title' => $work->title,
                'alternativeTitle' => $work->alternative_title,
                'synopsis' => $work->synopsis,
                'cover' => $work->coverUrl(800),
                'coverFull' => $work->coverUrl(),
                'status' => $work->status->value,
                'statusLabel' => $work->status->label(),
                'ageRating' => $work->age_rating,
                'ageRatingReason' => $work->age_rating_reason,
                'isKids' => $work->is_kids,
                'isAdult' => $work->is_adult,
                'style' => $work->style?->only('slug', 'name'),
                'licensing' => $work->licensing ? ['value' => $work->licensing->value, 'label' => $work->licensing->label()] : null,
                'releaseYear' => $work->release_year,
                'views' => $work->views_count,
                'ratingAvg' => $work->rating_avg,
                'ratingCount' => $work->rating_count,
                'isPublished' => $work->isPublished(),
                'reviewStatus' => $work->review_status->label(),
                'creators' => $work->creators->map(fn (Creator $c) => [
                    'slug' => $c->slug,
                    'name' => $c->name,
                    'role' => $c->pivot->role,
                    'roleLabel' => Creator::ROLES[$c->pivot->role] ?? $c->pivot->role,
                ]),
                'genres' => $work->genres->map->only('slug', 'name'),
                'tags' => $work->tags->map->only('slug', 'name'),
                'links' => $work->links->map->only('label', 'url'),
            ],
            'chapters' => $work->chapters->map(fn (Chapter $c) => [
                'slug' => $c->slug,
                'title' => $c->displayTitle(),
                'url' => $chapterUrl($c),
                'publishedAt' => $c->published_at?->toIso8601String(),
                'views' => $c->views_count,
            ]),
            'firstChapterUrl' => $firstChapter ? $chapterUrl($firstChapter) : null,
            'continueReading' => $progress?->chapter && $progress->chapter->isPublished() ? [
                'title' => $progress->chapter->displayTitle(),
                'url' => $chapterUrl($progress->chapter),
            ] : null,
            'comments' => CommentResource::collection($work->comments)->resolve($request),
            'interaction' => [
                // Comentar e dar nota: só leitor logado com e-mail confirmado, em obra publicada.
                'canInteract' => $work->isPublished() && $user?->hasVerifiedEmail(),
                'isGuest' => $user === null,
                'commentUrl' => route('works.comments.store', $work),
                'rateUrl' => route('works.rate', $work),
                'myRating' => $user ? $work->ratings()->where('user_id', $user->id)->value('score') : null,
            ],
            // Logado: link com o código pessoal (compartilhamento gera Pólen quando alguém abre).
            'shareUrl' => $work->isPublished() ? ShareLinks::urlFor($user, route('works.show', $work)) : null,
            // Autor sem conta ligada: oferece reivindicar a autoria.
            'claimableCreators' => $work->isPublished() && $user && ! Creator::where('user_id', $user->id)->exists()
                ? $work->creators->whereNull('user_id')->unique('id')->map(fn (Creator $c) => [
                    'name' => $c->name,
                    'url' => route('claims.create', $c),
                ])->values()
                : [],
        ])->withViewData(['seo' => new Seo(
            title: $work->seoTitle(),
            description: $work->seoDescription(),
            image: $work->shareImageUrl(),
            url: route('works.show', $work),
            type: 'book',
            index: $work->isPublished(),
        )]);
    }
}
