<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Redirecionamento de URL antiga para nova (preserva Google e links compartilhados).
 */
#[Fillable(['from_path', 'to_path', 'status_code'])]
class Redirect extends Model
{
    protected function casts(): array
    {
        return ['last_hit_at' => 'datetime', 'status_code' => 'integer', 'hits' => 'integer'];
    }
}
