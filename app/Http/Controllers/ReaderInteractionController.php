<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Work;
use App\Support\IpHash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Comentários e notas de leitores logados (e-mail confirmado).
 * Só em conteúdo publicado. Comentário com link vai para moderação.
 */
class ReaderInteractionController extends Controller
{
    public function commentOnWork(Request $request, Work $work): RedirectResponse
    {
        abort_unless($work->isPublished(), 404);

        return $this->comment($request, $work);
    }

    public function commentOnChapter(Request $request, Work $work, Chapter $chapter): RedirectResponse
    {
        abort_unless($work->isPublished() && $chapter->isPublished(), 404);

        return $this->comment($request, $chapter);
    }

    public function destroyComment(Request $request, Comment $comment): RedirectResponse
    {
        // Só quem escreveu apaga por aqui (a equipe modera pelo painel).
        abort_unless($comment->user_id !== null && $comment->user_id === $request->user()->id, 403);

        $comment->delete();

        return back();
    }

    public function rate(Request $request, Work $work): RedirectResponse
    {
        abort_unless($work->isPublished(), 404);

        $score = (int) $request->validate(['score' => ['required', 'integer', 'between:1,5']])['score'];

        // user_id não é preenchível em massa (de propósito): busca ou cria explicitamente.
        $rating = $work->ratings()->where('user_id', $request->user()->id)->first() ?? $work->ratings()->make();
        $rating->forceFill(['user_id' => $request->user()->id, 'score' => $score])->save();
        $work->refreshRating();

        Inertia::flash('rated', $score);

        return back();
    }

    private function comment(Request $request, Work|Chapter $target): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
            // Resposta só a comentário principal publicado do mesmo lugar (um nível).
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')
                ->where('commentable_type', $target->getMorphClass())
                ->where('commentable_id', $target->getKey())
                ->whereNull('parent_id')
                ->where('status', 'approved')
                ->whereNull('deleted_at')],
        ], [], ['body' => 'comentário']);

        $body = trim($data['body']);
        $hasLink = (bool) preg_match('~(https?://|www\.)\S+~i', $body);

        $comment = new Comment(['body' => $body]);
        $comment->commentable()->associate($target);
        $comment->forceFill([
            'user_id' => $request->user()->id,
            'parent_id' => $data['parent_id'] ?? null,
            'status' => $hasLink ? 'pending' : 'approved',
            'ip_hash' => IpHash::make($request->ip()),
        ])->save();

        Inertia::flash('commented', $hasLink ? 'pending' : 'approved');

        return back();
    }
}
