<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\Work;
use App\Notifications\CommentReported;
use App\Support\IpHash;
use App\Support\Pollen;
use App\Support\TeamMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Comentários, notas e curtidas de leitores logados (e-mail confirmado).
 * Só em conteúdo publicado. Comentário com link vai para moderação.
 * Curtir e comentar geram Pólen (regras em App\Support\Pollen).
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
        Pollen::reverse($comment);

        return back();
    }

    /**
     * Leitor denuncia um comentário publicado. Uma denúncia por leitor; com
     * CommentReport::AUTO_HIDE_AT denúncias o comentário sai do ar até a equipe analisar.
     */
    public function reportComment(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($comment->status === 'approved', 404);
        abort_if($comment->user_id === $request->user()->id, 403, 'Você não pode denunciar o próprio comentário.');

        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(CommentReport::REASONS))],
            'details' => ['nullable', 'string', 'max:500'],
        ], [], ['reason' => 'motivo', 'details' => 'detalhes']);

        // user_id não é preenchível em massa: verifica e cria explicitamente.
        if (! $comment->reports()->where('user_id', $request->user()->id)->exists()) {
            $report = $comment->reports()->make($data);
            $report->forceFill(['user_id' => $request->user()->id])->save();

            $total = $comment->reports()->count();
            $hidden = $total >= CommentReport::AUTO_HIDE_AT;
            if ($hidden) {
                $comment->forceFill(['status' => 'pending'])->save();
            }

            // Avisa a moderação na 1ª denúncia e quando o comentário sai do ar (sem um e-mail por denúncia).
            if ($total === 1 || $total === CommentReport::AUTO_HIDE_AT) {
                TeamMail::send('reports', new CommentReported($comment, $report, $total, $hidden));
            }
        }

        Inertia::flash('reported', $comment->id);

        return back();
    }

    /**
     * Curtir / descurtir um capítulo. A 1ª curtida gera Pólen (descurtir e curtir de novo não gera outra vez).
     */
    public function like(Request $request, Work $work, Chapter $chapter): RedirectResponse
    {
        abort_unless($work->isPublished() && $chapter->isPublished(), 404);
        $user = $request->user();

        $liked = DB::table('chapter_likes')->where('user_id', $user->id)->where('chapter_id', $chapter->id);
        if ($liked->exists()) {
            $liked->delete();

            return back();
        }

        DB::table('chapter_likes')->insertOrIgnore(['user_id' => $user->id, 'chapter_id' => $chapter->id, 'created_at' => now()]);
        $this->flashPollen(Pollen::reward('like', $user, $work, $chapter, "{$user->id}:{$chapter->id}"));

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
        $this->flashPollen(Pollen::rewardComment($comment));

        return back();
    }

    private function flashPollen(int $amount): void
    {
        if ($amount > 0) {
            Inertia::flash('toast', ['type' => 'success', 'message' => "+{$amount} Pólen na sua carteira!"]);
        }
    }
}
