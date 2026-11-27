<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Moderação de comentários (equipe).
 */
class CommentController extends Controller
{
    public const STATUSES = ['approved' => 'Publicado', 'pending' => 'Aguardando', 'spam' => 'Spam'];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $comments = Comment::query()
            ->with(['user:id,name', 'commentable' => fn (MorphTo $m) => $m->morphWith([Chapter::class => ['work']])])
            ->when($filters['status'] ?? null, fn (Builder $q, string $s) => $q->where('status', $s))
            ->when($filters['q'] ?? null, fn (Builder $q, string $t) => $q->where('body', 'like', '%'.addcslashes($t, '%_\\').'%'))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('admin/comments/Index', [
            'comments' => $comments->through(fn (Comment $c) => [
                'id' => $c->id,
                'author' => $c->authorName(),
                'email' => $c->user ? null : $c->author_email,
                'body' => $c->body,
                'status' => $c->status,
                'createdAt' => $c->created_at?->toIso8601String(),
                'isReply' => $c->parent_id !== null,
                'where' => $this->where($c),
            ]),
            'filters' => ['status' => $filters['status'] ?? '', 'q' => $filters['q'] ?? ''],
            'statuses' => collect(self::STATUSES)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
        ]);
    }

    public function update(Request $request, Comment $comment): RedirectResponse
    {
        $comment->forceFill($request->validate(['status' => ['required', Rule::in(array_keys(self::STATUSES))]]))->save();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Comentário atualizado.']);

        return back();
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Comentário removido.']);

        return back();
    }

    /**
     * @return array{label: string, url: string}|null
     */
    private function where(Comment $comment): ?array
    {
        return match (true) {
            $comment->commentable instanceof Work => ['label' => $comment->commentable->title, 'url' => route('works.show', $comment->commentable)],
            $comment->commentable instanceof Chapter => [
                'label' => "{$comment->commentable->work->title} — {$comment->commentable->displayTitle()}",
                'url' => route('chapters.show', [$comment->commentable->work, $comment->commentable]),
            ],
            default => null,
        };
    }
}
