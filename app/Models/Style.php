<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Estilo/categoria da obra (HQ, mangá, tirinha...). Cada obra tem no máximo um.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property-read int $works_count Presente quando a consulta usa withCount('works')
 */
#[Fillable(['slug', 'name'])]
class Style extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<Work, $this>
     */
    public function works(): HasMany
    {
        return $this->hasMany(Work::class);
    }
}
