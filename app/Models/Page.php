<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Página institucional (Sobre, Contato...).
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property ?string $body
 * @property ?CarbonImmutable $published_at
 * @property ?string $seo_title
 * @property ?string $seo_description
 * @property ?CarbonImmutable $created_at
 * @property ?CarbonImmutable $updated_at
 */
#[Fillable(['slug', 'title', 'body', 'published_at', 'seo_title', 'seo_description'])]
class Page extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
