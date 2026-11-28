<?php

namespace App\Models;

use App\Enums\WorkLicensing;
use App\Enums\WorkStatus;
use App\Models\Concerns\HasCuration;
use App\Support\Media\MediaUrl;
use Carbon\CarbonImmutable;
use Database\Factories\WorkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Obra (quadrinho). Aparece no site só depois de aprovada pela curadoria.
 * licensing, age_rating_reason e is_kids não são preenchíveis em massa: só equipe/curadoria definem.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property ?string $alternative_title
 * @property ?string $synopsis
 * @property WorkStatus $status
 * @property ?int $style_id
 * @property ?WorkLicensing $licensing
 * @property ?string $cover_path
 * @property ?string $banner_path
 * @property ?string $age_rating
 * @property ?string $age_rating_reason
 * @property bool $is_kids
 * @property bool $is_adult
 * @property bool $is_featured
 * @property ?int $release_year
 * @property int $views_count
 * @property float $rating_avg
 * @property int $rating_count
 * @property ?CarbonImmutable $last_chapter_at
 * @property ?string $seo_title
 * @property ?string $seo_description
 * @property ?int $created_by
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 * @property-read CreatorWork $pivot Presente quando carregada via Creator::works()
 */
#[Fillable([
    'slug', 'title', 'alternative_title', 'synopsis', 'cover_path', 'banner_path', 'status', 'style_id',
    'age_rating', 'is_adult', 'release_year', 'seo_title', 'seo_description',
])]
class Work extends Model
{
    /** @use HasFactory<WorkFactory> */
    use HasCuration, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => WorkStatus::class,
            'licensing' => WorkLicensing::class,
            'is_adult' => 'boolean',
            'is_kids' => 'boolean',
            'is_featured' => 'boolean',
            'release_year' => 'integer',
            'views_count' => 'integer',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'last_chapter_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<Chapter, $this>
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('position');
    }

    /**
     * @return BelongsTo<Style, $this>
     */
    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    /**
     * @return BelongsToMany<Creator, $this, CreatorWork>
     */
    public function creators(): BelongsToMany
    {
        return $this->belongsToMany(Creator::class)
            ->using(CreatorWork::class)
            ->withPivot('role', 'position')
            ->orderByPivot('position');
    }

    /**
     * @return BelongsToMany<Genre, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class)->orderBy('name');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /**
     * @return HasMany<WorkLink, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(WorkLink::class)->orderBy('position');
    }

    /**
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * @return HasMany<WorkRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(WorkRevision::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Quem pode editar como autor: quem criou ou quem está vinculado a um produtor da obra.
     */
    public function isOwnedBy(User $user): bool
    {
        return $this->created_by === $user->id
            || $this->creators()->where('creators.user_id', $user->id)->exists();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('created_by', $user->id)
            ->orWhereHas('creators', fn (Builder $c) => $c->where('creators.user_id', $user->id)));
    }

    /**
     * Recalcula média e total de votos (votos antigos por IP + votos de leitores).
     */
    public function refreshRating(): void
    {
        $stats = $this->ratings()->toBase()->selectRaw('count(*) as total, avg(score) as average')->first();

        $this->forceFill([
            'rating_count' => (int) $stats->total,
            'rating_avg' => round((float) $stats->average, 2),
        ])->saveQuietly();
    }

    public function coverUrl(?int $width = null): ?string
    {
        return $width ? MediaUrl::variant($this->cover_path, $width) : MediaUrl::for($this->cover_path);
    }

    /** Capa para prévias de link (JPEG quando disponível). */
    public function shareImageUrl(): ?string
    {
        return MediaUrl::og($this->cover_path);
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function seoDescription(): ?string
    {
        $text = $this->seo_description ?: $this->synopsis;

        return $text ? str($text)->squish()->limit(160)->toString() : null;
    }
}
