<?php

namespace App\Models;

use App\Support\Media\MediaUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $position
 * @property string $path
 * @property ?int $width
 * @property ?int $height
 */
#[Fillable(['position', 'path', 'width', 'height', 'size_bytes'])]
class ChapterPage extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function url(): ?string
    {
        return MediaUrl::for($this->path);
    }
}
