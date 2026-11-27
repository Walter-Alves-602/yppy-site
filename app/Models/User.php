<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'legacy_wp_id'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @var list<Role>|null */
    private ?array $cachedRoles = null;

    /**
     * Perfis acumuláveis (tabela role_user). Lista vazia = leitor.
     *
     * @return list<Role>
     */
    public function roles(): array
    {
        if (! $this->exists) {
            return [];
        }

        return $this->cachedRoles ??= DB::table('role_user')
            ->where('user_id', $this->id)
            ->pluck('role')
            ->map(fn (string $role) => Role::tryFrom($role))
            ->filter()
            ->values()
            ->all();
    }

    public function hasRole(Role ...$roles): bool
    {
        return array_intersect(
            array_map(fn (Role $r) => $r->value, $roles),
            array_map(fn (Role $r) => $r->value, $this->roles()),
        ) !== [];
    }

    /** Pode aprovar obras, capítulos, edições e pedidos de autor. */
    public function isReviewer(): bool
    {
        return $this->hasRole(...Role::reviewers());
    }

    /** Equipe da editora (vê conteúdo não publicado e acessa o painel). */
    public function isStaff(): bool
    {
        return $this->hasRole(Role::Admin, Role::Curator, Role::Editor);
    }

    public function grantRole(Role $role, ?User $grantedBy = null): void
    {
        DB::table('role_user')->insertOrIgnore([
            'user_id' => $this->id,
            'role' => $role->value,
            'granted_by' => $grantedBy?->id,
            'created_at' => now(),
        ]);
        $this->cachedRoles = null;
    }

    public function revokeRole(Role $role): void
    {
        DB::table('role_user')->where('user_id', $this->id)->where('role', $role->value)->delete();
        $this->cachedRoles = null;
    }

    /**
     * Perfil de produtor ligado à conta (autores).
     *
     * @return HasOne<Creator, $this>
     */
    public function creator(): HasOne
    {
        return $this->hasOne(Creator::class);
    }

    /**
     * @return BelongsToMany<Work, $this>
     */
    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Work::class, 'favorites')->withPivot('created_at');
    }

    /**
     * @return HasMany<ReadingProgress, $this>
     */
    public function readingProgress(): HasMany
    {
        return $this->hasMany(ReadingProgress::class);
    }

    /**
     * @return HasMany<AuthorApplication, $this>
     */
    public function authorApplications(): HasMany
    {
        return $this->hasMany(AuthorApplication::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
