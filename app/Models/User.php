<?php

namespace App\Models;

use App\Enums\Role;
use App\Http\Controllers\Auth\GoogleAuthController;
use Carbon\CarbonImmutable;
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
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string|null $google_id Conta Google ligada (login com o Google)
 * @property string $password
 * @property bool $has_password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $deletion_requested_at Exclusão pedida (conta suspensa até ser apagada)
 * @property CarbonImmutable|null $birth_date
 * @property bool $recommendations_enabled
 * @property int $pollen_balance Saldo de Pólen (cache do livro-razão wallet_entries; só o dono vê)
 * @property string|null $share_code Código pessoal dos links compartilhados
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'username', 'email', 'password', 'birth_date', 'recommendations_enabled'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'legacy_wp_id', 'share_code', 'google_id'])]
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

        return $this->cachedRoles ??= array_values(DB::table('role_user')
            ->where('user_id', $this->id)
            ->pluck('role')
            ->map(fn (string $role) => Role::tryFrom($role))
            ->filter()
            ->all());
    }

    /**
     * Código pessoal usado nos links compartilhados (gerado na primeira vez).
     */
    /** Idade mínima para criar conta (crianças leem a Área infantil sem conta). */
    public const MIN_SIGNUP_AGE = 12;

    /** Dias que a conta fica suspensa depois do pedido de exclusão, antes de ser apagada. */
    public const DELETION_GRACE_DAYS = 30;

    /** Valores padrão de contas novas (iguais aos do banco). */
    protected $attributes = ['pollen_balance' => 0, 'recommendations_enabled' => true, 'has_password' => true];

    /** A pessoa conhece a própria senha (false: conta criada pelo Google, ainda sem senha). */
    public function hasPassword(): bool
    {
        return (bool) ($this->getAttributes()['has_password'] ?? true);
    }

    /** Pode confirmar a identidade pelo Google (conta ligada e login com o Google configurado). */
    public function canConfirmWithGoogle(): bool
    {
        return filled($this->getAttributes()['google_id'] ?? null) && GoogleAuthController::enabled();
    }

    /**
     * Nome mostrado para outras pessoas (comentários): o apelido; sem apelido, só o primeiro nome.
     */
    public function publicName(): string
    {
        $nick = $this->getAttributes()['username'] ?? null;
        if (filled($nick)) {
            return (string) $nick;
        }

        return Str::before(trim($this->name), ' ') ?: 'Leitor';
    }

    /** Idade em anos; null se a data de nascimento não foi informada (contas antigas). */
    public function age(): ?int
    {
        $birth = $this->getAttributes()['birth_date'] ?? null;

        return $birth ? (int) CarbonImmutable::parse($birth)->diffInYears(now()) : null;
    }

    /** Data em que a conta será apagada de vez; null se não há pedido de exclusão. */
    public function deletionDate(): ?CarbonImmutable
    {
        $requested = $this->getAttributes()['deletion_requested_at'] ?? null;

        return $requested ? CarbonImmutable::parse($requested)->addDays(self::DELETION_GRACE_DAYS) : null;
    }

    /** Menor de idade confirmado pela data de nascimento. */
    public function isMinor(): bool
    {
        $age = $this->age();

        return $age !== null && $age < 18;
    }

    public function shareCode(): string
    {
        // A conta pode ter sido carregada sem a coluna (ex.: recém-criada): lê direto do banco.
        $code = $this->getAttributes()['share_code'] ?? DB::table('users')->where('id', $this->id)->value('share_code');
        if ($code) {
            return (string) $code;
        }

        do {
            $code = Str::lower(Str::random(10));
        } while (self::where('share_code', $code)->exists());

        $this->forceFill(['share_code' => $code])->save();

        return $code;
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
            'deletion_requested_at' => 'datetime',
            'has_password' => 'boolean',
            'birth_date' => 'date',
            'recommendations_enabled' => 'boolean',
        ];
    }
}
