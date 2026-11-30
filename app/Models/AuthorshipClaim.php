<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Support\Pollen;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pedido de uma conta para ser reconhecida como autora de um produtor já cadastrado.
 *
 * @property int $id
 * @property int $user_id
 * @property int $creator_id
 * @property string $message
 * @property list<string> $evidence_urls
 * @property ReviewStatus $status
 * @property ?int $reviewed_by
 * @property ?CarbonImmutable $reviewed_at
 * @property ?string $review_notes
 * @property int $pollen_transferred
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 */
#[Fillable(['message', 'evidence_urls'])]
class AuthorshipClaim extends Model
{
    protected function casts(): array
    {
        return [
            'evidence_urls' => 'array',
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
            'pollen_transferred' => 'integer',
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
     * @return BelongsTo<Creator, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    /**
     * Aprova: liga a conta ao produtor, dá o perfil de Autor e transfere o Pólen reservado.
     * Os outros pedidos pendentes para o mesmo produtor são recusados automaticamente.
     */
    public function approve(User $reviewer, ?string $notes = null): void
    {
        DB::transaction(function () use ($reviewer, $notes) {
            $creator = Creator::whereKey($this->creator_id)->lockForUpdate()->firstOrFail();
            if ($creator->user_id !== null) {
                throw new RuntimeException('Este produtor já está ligado a uma conta.');
            }
            if (Creator::where('user_id', $this->user_id)->exists()) {
                throw new RuntimeException('Esta conta já está ligada a outro produtor.');
            }

            $creator->forceFill(['user_id' => $this->user_id])->save();
            $this->user->grantRole(Role::Author, $reviewer);
            $transferred = Pollen::transferReserved($creator, $this->user);

            $this->forceFill([
                'status' => ReviewStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
                'pollen_transferred' => $transferred,
            ])->save();

            self::where('creator_id', $this->creator_id)->whereKeyNot($this->id)->where('status', ReviewStatus::Pending)
                ->update([
                    'status' => ReviewStatus::Rejected->value,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                    'review_notes' => 'A autoria foi confirmada para outra conta.',
                ]);
        });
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
