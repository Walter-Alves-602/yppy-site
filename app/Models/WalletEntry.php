<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Lançamento da carteira (livro-razão). Criado só por App\Support\Pollen.
 *
 * @property int $id
 * @property ?int $user_id
 * @property ?int $creator_id
 * @property string $currency
 * @property int $amount
 * @property string $reason
 * @property ?int $actor_id
 * @property ?int $work_id
 * @property ?string $subject_type
 * @property ?int $subject_id
 * @property string $idempotency_key
 * @property ?CarbonImmutable $reversed_at
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 */
class WalletEntry extends Model
{
    /** Textos do histórico da carteira. */
    public const REASONS = [
        'like' => 'Você curtiu um capítulo',
        'comment' => 'Você comentou',
        'share' => 'Alguém abriu um link que você compartilhou',
        'author_like' => 'Um leitor curtiu sua obra',
        'author_comment' => 'Um leitor comentou sua obra',
        'author_share' => 'Sua obra foi compartilhada',
        'reversal' => 'Estorno (comentário removido pela moderação)',
    ];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'reversed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
