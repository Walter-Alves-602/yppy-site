<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Onde o leitor parou em cada obra (um registro por usuário e obra).
 */
#[Fillable(['user_id', 'work_id', 'chapter_id', 'page', 'read_at'])]
class ReadingProgress extends Model
{
    protected $table = 'reading_progress';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'page' => 'integer'];
    }

    /**
     * @return BelongsTo<Work, $this>
     */
    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }

    /**
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }
}
