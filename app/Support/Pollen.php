<?php

namespace App\Support;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Creator;
use App\Models\User;
use App\Models\WalletEntry;
use App\Models\Work;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Regras do Pólen (moeda de participação). Toda concessão passa por aqui e é validada no servidor.
 *
 * - Ações (curtir, comentar, compartilhar) geram Pólen para quem fez E para cada autor da obra
 *   (cada um recebe o valor inteiro).
 * - Autor sem conta (ou sem autoria confirmada): fica reservado no produtor e é transferido,
 *   retroativo, quando a autoria é confirmada.
 * - Cada ação credita uma única vez (chave única no livro-razão).
 * - Limites por leitor: 20 Pólen/dia em ações; compartilhamento até 5/dia.
 * - Não gera: e-mail não confirmado, obra não publicada, área infantil, autor agindo na própria obra.
 */
final class Pollen
{
    /** Pólen por ação: [quem fez, cada autor]. */
    public const REWARDS = [
        'like' => [1, 1],
        'comment' => [2, 2],
        'share' => [1, 1],
    ];

    /** Máximo que um leitor ganha por dia com ações. */
    public const DAILY_LIMIT = 20;

    /** Máximo que um leitor ganha por dia com compartilhamentos (decisão da CEO). */
    public const SHARE_DAILY_LIMIT = 5;

    /** Pólen ligado? (POLLEN_ENABLED; desligado até o lançamento.) */
    public static function enabled(): bool
    {
        return (bool) config('yppy.pollen_enabled');
    }

    /**
     * Credita uma ação. Retorna quanto Pólen quem fez a ação ganhou (0 se não valeu).
     *
     * @param  'like'|'comment'|'share'  $action
     * @param  string  $uniqueKey  identifica a ação (ex.: "12:345" = leitor 12, capítulo 345)
     */
    public static function reward(string $action, User $actor, Work $work, Model $subject, string $uniqueKey): int
    {
        if (! self::enabled() || ! self::eligible($actor, $work)) {
            return 0;
        }

        [$actorAmount, $authorAmount] = self::REWARDS[$action];
        $key = "{$action}:{$uniqueKey}";

        try {
            return DB::transaction(function () use ($action, $actor, $work, $subject, $key, $actorAmount, $authorAmount) {
                // Trava a linha do leitor: evita estourar o limite com cliques simultâneos.
                User::whereKey($actor->id)->lockForUpdate()->first();

                if (WalletEntry::where('idempotency_key', "{$key}:actor")->exists()) {
                    return 0;
                }

                $earnedToday = self::earnedToday($actor);
                if ($earnedToday + $actorAmount > self::DAILY_LIMIT) {
                    return 0;
                }
                if ($action === 'share' && self::earnedToday($actor, ['share']) + $actorAmount > self::SHARE_DAILY_LIMIT) {
                    return 0;
                }

                self::entry($actor, null, $actorAmount, $action, $actor, $work, $subject, "{$key}:actor");

                foreach (self::creatorsOf($work) as $creator) {
                    self::entry($creator->user, $creator, $authorAmount, "author_{$action}", $actor, $work, $subject, "{$key}:creator:{$creator->id}");
                }

                return $actorAmount;
            });
        } catch (QueryException $e) {
            // Corrida com a mesma ação ao mesmo tempo: a chave única já garantiu um só crédito.
            if (str_contains(strtolower($e->getMessage()), 'unique') || str_contains($e->getMessage(), '1062')) {
                return 0;
            }
            throw $e;
        }
    }

    /**
     * Comentário publicado: 1 crédito por leitor por obra/capítulo por dia.
     * Chamado na publicação (direta ou aprovada pela moderação).
     */
    public static function rewardComment(Comment $comment): int
    {
        if ($comment->status !== 'approved' || $comment->user_id === null) {
            return 0;
        }

        $target = $comment->commentable;
        $work = $target instanceof Chapter ? $target->work : $target;
        $user = $comment->user;
        if (! $work instanceof Work || ! $user instanceof User) {
            return 0;
        }

        $day = ($comment->created_at ?? now())->toDateString();

        return self::reward('comment', $user, $work, $comment, "{$user->id}:{$comment->commentable_type}:{$comment->commentable_id}:{$day}");
    }

    /**
     * Estorna tudo o que uma ação gerou (ex.: comentário removido pela moderação).
     */
    public static function reverse(Model $subject): void
    {
        DB::transaction(function () use ($subject) {
            $entries = WalletEntry::where('subject_type', $subject->getMorphClass())
                ->where('subject_id', $subject->getKey())
                ->where('amount', '>', 0)
                ->whereNull('reversed_at')
                ->lockForUpdate()
                ->get();

            foreach ($entries as $entry) {
                $entry->forceFill(['reversed_at' => now()])->save();
                $reversal = new WalletEntry;
                $reversal->forceFill([
                    'user_id' => $entry->user_id,
                    'creator_id' => $entry->creator_id,
                    'currency' => $entry->currency,
                    'amount' => -$entry->amount,
                    'reason' => 'reversal',
                    'actor_id' => $entry->actor_id,
                    'work_id' => $entry->work_id,
                    'subject_type' => $entry->subject_type,
                    'subject_id' => $entry->subject_id,
                    'idempotency_key' => "reversal:{$entry->id}",
                ])->save();
                self::adjustBalance($entry->user_id, $entry->creator_id, -$entry->amount);
            }
        });
    }

    /**
     * Autoria confirmada: o Pólen reservado no produtor passa para a conta (retroativo).
     * Só Pólen; Seeds nunca são retroativos.
     */
    public static function transferReserved(Creator $creator, User $user): int
    {
        return DB::transaction(function () use ($creator, $user) {
            $locked = Creator::whereKey($creator->id)->lockForUpdate()->firstOrFail();
            $amount = $locked->pollen_reserved;

            WalletEntry::where('creator_id', $creator->id)->whereNull('user_id')->where('currency', 'pollen')
                ->update(['user_id' => $user->id]);
            $locked->forceFill(['pollen_reserved' => 0])->save();
            if ($amount !== 0) {
                User::whereKey($user->id)->increment('pollen_balance', $amount);
            }

            return $amount;
        });
    }

    /**
     * Quanto o leitor já ganhou hoje com as próprias ações (estornos não devolvem o limite).
     *
     * @param  list<string>  $reasons
     */
    public static function earnedToday(User $actor, array $reasons = ['like', 'comment', 'share']): int
    {
        return (int) WalletEntry::where('actor_id', $actor->id)
            ->where('user_id', $actor->id)
            ->whereIn('reason', $reasons)
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('amount');
    }

    private static function eligible(User $actor, Work $work): bool
    {
        if (! $actor->hasVerifiedEmail() || ! $work->isPublished() || $work->is_kids) {
            return false;
        }

        // Autor agindo na própria obra não gera Pólen para ninguém.
        return ! ($work->created_by === $actor->id || self::creatorsOf($work)->contains(fn (Creator $c) => $c->user_id === $actor->id));
    }

    /**
     * Produtores creditados na obra, sem repetir (a mesma pessoa em roteiro e arte recebe uma vez).
     *
     * @return Collection<int, Creator>
     */
    private static function creatorsOf(Work $work): Collection
    {
        return Creator::query()
            ->whereIn('id', DB::table('creator_work')->where('work_id', $work->id)->select('creator_id'))
            ->with('user')
            ->get()
            ->toBase();
    }

    private static function entry(?User $user, ?Creator $creator, int $amount, string $reason, User $actor, Work $work, Model $subject, string $key): void
    {
        $entry = new WalletEntry;
        $entry->forceFill([
            'user_id' => $user?->id,
            // Sem conta ligada: fica reservado no produtor.
            'creator_id' => $creator?->id,
            'currency' => 'pollen',
            'amount' => $amount,
            'reason' => $reason,
            'actor_id' => $actor->id,
            'work_id' => $work->id,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'idempotency_key' => $key,
        ])->save();

        self::adjustBalance($user?->id, $creator?->id, $amount);
    }

    /** Com conta ligada, o saldo é da conta; sem conta, fica reservado no produtor. */
    private static function adjustBalance(?int $userId, ?int $creatorId, int $amount): void
    {
        if ($userId) {
            User::whereKey($userId)->increment('pollen_balance', $amount);
        } elseif ($creatorId) {
            Creator::whereKey($creatorId)->increment('pollen_reserved', $amount);
        }
    }
}
