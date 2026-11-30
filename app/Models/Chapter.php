<?php

namespace App\Models;

use App\Models\Concerns\HasCuration;
use Carbon\CarbonImmutable;
use Database\Factories\ChapterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Capítulo/edição de uma obra. Todo capítulo passa pela curadoria,
 * mesmo em obra já aprovada.
 *
 * @property int $id
 * @property int $work_id
 * @property string $slug
 * @property ?string $number
 * @property ?string $title
 * @property int $position
 * @property ?string $volume
 * @property ?string $warning
 * @property ?string $review_flag Pedido de conferência para a curadoria (não tira do ar)
 * @property int $views_count
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 */
#[Fillable(['slug', 'number', 'title', 'volume', 'position', 'warning', 'published_at'])]
class Chapter extends Model
{
    /** @use HasFactory<ChapterFactory> */
    use HasCuration, HasFactory;

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'views_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    /**
     * @return HasMany<ChapterPage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(ChapterPage::class)->orderBy('position');
    }

    /**
     * @return MorphMany<Comment, $this>
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Capítulo público: aprovado, publicado e de obra também pública.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->published()->whereHas('work', fn (Builder $w) => $w->published());
    }

    public function displayTitle(): string
    {
        return $this->title ?: ($this->number ? "Capítulo {$this->number}" : 'Capítulo');
    }
}
