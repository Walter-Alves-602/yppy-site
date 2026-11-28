<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Denúncia de um comentário por um leitor (uma por leitor por comentário).
 *
 * @property int $id
 * @property string $reason
 * @property ?string $details
 */
#[Fillable(['reason', 'details'])]
class CommentReport extends Model
{
    /** Motivos oferecidos ao leitor. */
    public const REASONS = [
        'spam' => 'Spam ou propaganda',
        'offensive' => 'Ofensivo ou assédio',
        'inappropriate' => 'Conteúdo impróprio',
        'spoiler' => 'Spoiler sem aviso',
        'other' => 'Outro motivo',
    ];

    /** Com esta quantidade de denúncias o comentário sai do ar até a equipe analisar. */
    public const AUTO_HIDE_AT = 3;

    /**
     * @return BelongsTo<Comment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
