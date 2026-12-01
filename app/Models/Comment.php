<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Comentário em obra ou capítulo. Comentários antigos de visitantes sem conta
 * guardam nome/e-mail; os novos exigem login.
 *
 * @property int $id
 * @property string $status approved | pending | spam
 * @property string $body
 * @property ?int $user_id
 * @property ?int $parent_id
 * @property string $commentable_type
 * @property int $commentable_id
 * @property ?string $author_name
 * @property ?string $author_email
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 */
#[Fillable(['body'])]
class Comment extends Model
{
    use SoftDeletes;

    /**
     * @return MorphTo<Model, $this>
     */
    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Comment, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')->oldest();
    }

    /**
     * @return HasMany<CommentReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class);
    }

    /**
     * Adiciona "reported_by_me" (o leitor logado já denunciou este comentário?).
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithMyReport(Builder $query, ?User $user): void
    {
        $query->withExists(['reports as reported_by_me' => fn (Builder $r) => $r->where('user_id', $user->id ?? 0)]);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', 'approved')
            // Conta com exclusão pedida: os comentários somem enquanto ela estiver suspensa.
            ->where(fn (Builder $q) => $q->whereNull('user_id')
                ->orWhereNotIn('user_id', User::query()->select('id')->whereNotNull('deletion_requested_at')));
    }

    /** Nome completo (só para a equipe, no painel e nos avisos). */
    public function authorName(): string
    {
        return $this->user->name ?? $this->author_name ?? 'Visitante';
    }

    /** Nome mostrado no site: o apelido de quem comentou (ver User::publicName). */
    public function publicAuthorName(): string
    {
        return $this->user?->publicName() ?? $this->author_name ?? 'Visitante';
    }
}
