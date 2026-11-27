<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pedido de um leitor para virar autor.
 *
 * @property ReviewStatus $status
 */
#[Fillable(['message', 'portfolio_url'])]
class AuthorApplication extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approve(User $reviewer, ?string $notes = null): void
    {
        $this->user->grantRole(Role::Author, $reviewer);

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
