<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pedido para publicar na Yppy ("Quero ser autor"): dados do autor e a obra inteira.
 * Aprovado, a conta vira Autor. Autor menor sem autorização dos pais: a obra aprovada
 * só vai ao ar no aniversário de 18 anos (App\Support\MinorPublication).
 *
 * @property int $id
 * @property int $user_id
 * @property ?string $artistic_name
 * @property ?string $work_title
 * @property ?int $age_at_submission
 * @property bool $is_minor
 * @property bool $incomplete_story
 * @property ?string $message
 * @property ?string $portfolio_url
 * @property ?string $work_file_path
 * @property ?string $work_url
 * @property ?array<string, mixed> $answers
 * @property ReviewStatus $status
 * @property ?int $reviewed_by
 * @property ?CarbonImmutable $reviewed_at
 * @property ?string $review_notes
 * @property ?list<string> $rejection_reasons
 * @property ?CarbonImmutable $guardian_authorized_at
 * @property ?CarbonImmutable $created_at
 */
#[Fillable(['message', 'portfolio_url', 'artistic_name', 'work_title', 'work_url', 'answers'])]
class AuthorApplication extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
            'guardian_authorized_at' => 'datetime',
            'is_minor' => 'boolean',
            'incomplete_story' => 'boolean',
            'age_at_submission' => 'integer',
            'answers' => 'array',
            'rejection_reasons' => 'array',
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

    /**
     * @param  list<string>  $reasons  chaves de App\Support\Rejection::REASONS
     */
    public function reject(User $reviewer, ?string $notes, array $reasons = []): void
    {
        $this->forceFill([
            'status' => ReviewStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
            'rejection_reasons' => $reasons,
        ])->save();
    }
}
