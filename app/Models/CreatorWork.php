<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Crédito de um produtor numa obra (tabela creator_work).
 *
 * @property int $work_id
 * @property int $creator_id
 * @property string $role author | artist | colorist | letterer | editor
 * @property int $position
 */
class CreatorWork extends Pivot
{
    protected $table = 'creator_work';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }
}
