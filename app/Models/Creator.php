<?php

namespace App\Models;

use App\Support\Media\MediaUrl;
use Carbon\CarbonImmutable;
use Database\Factories\CreatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Produtor (autor, artista, colorista...). Pode estar ligado a uma conta
 * de usuário: é assim que um autor edita as próprias obras.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property ?int $user_id
 * @property ?string $bio
 * @property ?string $affiliation
 * @property ?string $photo_path
 * @property ?array<string, string> $links
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 * @property-read CreatorWork $pivot Presente quando carregado via Work::creators()
 */
#[Fillable(['slug', 'name', 'bio', 'affiliation', 'photo_path', 'links'])]
class Creator extends Model
{
    /** @use HasFactory<CreatorFactory> */
    use HasFactory;

    /** Funções na obra (coluna creator_work.role) */
    public const ROLES = [
        'author' => 'Roteiro',
        'artist' => 'Arte',
        'colorist' => 'Cores',
        'letterer' => 'Letreiramento',
        'editor' => 'Edição',
    ];

    protected function casts(): array
    {
        return ['links' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsToMany<Work, $this, CreatorWork>
     */
    public function works(): BelongsToMany
    {
        return $this->belongsToMany(Work::class)->using(CreatorWork::class)->withPivot('role', 'position');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photoUrl(?int $width = null): ?string
    {
        return $width ? MediaUrl::variant($this->photo_path, $width) : MediaUrl::for($this->photo_path);
    }
}
