<?php

namespace App\Models\Concerns;

use App\Enums\ReviewStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Curadoria compartilhada por obras e capítulos: só o que foi aprovado
 * E já tem data de publicação no passado aparece no site.
 *
 * @property ReviewStatus $review_status
 * @property ?string $review_notes
 * @property ?int $reviewed_by
 * @property ?CarbonImmutable $submitted_at
 * @property ?CarbonImmutable $reviewed_at
 * @property ?CarbonImmutable $published_at
 */
trait HasCuration
{
    public function initializeHasCuration(): void
    {
        $this->mergeCasts([
            'review_status' => ReviewStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ]);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('review_status'), ReviewStatus::Approved)
            ->whereNotNull($this->qualifyColumn('published_at'))
            ->where($this->qualifyColumn('published_at'), '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->review_status === ReviewStatus::Approved
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function submitForReview(): void
    {
        $this->forceFill(['review_status' => ReviewStatus::Pending, 'submitted_at' => now()])->save();
    }

    public function approve(User $reviewer, ?string $notes = null): void
    {
        $this->forceFill([
            'review_status' => ReviewStatus::Approved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
            'published_at' => $this->published_at ?? now(),
        ])->save();
    }

    public function reject(User $reviewer, string $notes): void
    {
        $this->forceFill([
            'review_status' => ReviewStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
        ])->save();
    }
}
