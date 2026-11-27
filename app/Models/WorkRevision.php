<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alteração proposta por um autor para uma obra já aprovada.
 * A versão no ar só muda quando um curador ou admin aprovar.
 *
 * @property array<string, mixed> $changes
 * @property ReviewStatus $status
 */
#[Fillable(['changes'])]
class WorkRevision extends Model
{
    /** Campos que um autor pode propor alterar. */
    public const EDITABLE = ['title', 'alternative_title', 'synopsis', 'cover_path', 'banner_path', 'status', 'age_rating', 'is_adult', 'release_year'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * Alterações propostas. Não use $this->changes dentro do model: o Eloquent tem
     * uma propriedade interna com esse nome (o que mudou no último save).
     *
     * @return array<string, mixed>
     */
    public function proposedChanges(): array
    {
        return $this->getAttribute('changes') ?? [];
    }

    public function approve(User $reviewer, ?string $notes = null): void
    {
        $this->work->forceFill(array_intersect_key($this->proposedChanges(), array_flip(self::EDITABLE)))->save();

        $this->forceFill([
            'status' => ReviewStatus::Approved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ])->save();
    }

    public function reject(User $reviewer, string $notes): void
    {
        $this->forceFill([
            'status' => ReviewStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ])->save();
    }
}
