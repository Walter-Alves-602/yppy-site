<?php

namespace App\Support;

use App\Enums\ReviewStatus;
use App\Models\AuthorApplication;
use App\Models\Chapter;
use App\Models\Work;
use App\Models\WorkRevision;

/**
 * Contagens da fila de curadoria.
 */
final class Curation
{
    /** Classificações indicativas aceitas (definidas só por curador/admin). */
    public const AGE_RATINGS = [
        'L' => 'Livre',
        '10' => '10 anos',
        '12' => '12 anos',
        '14' => '14 anos',
        '16' => '16 anos',
        '18' => '18 anos',
    ];

    /**
     * @return array{works: int, chapters: int, revisions: int, applications: int}
     */
    public static function pending(): array
    {
        return [
            'works' => Work::where('review_status', ReviewStatus::Pending)->count(),
            'chapters' => Chapter::where('review_status', ReviewStatus::Pending)->count(),
            'revisions' => WorkRevision::where('status', ReviewStatus::Pending)->count(),
            'applications' => AuthorApplication::where('status', ReviewStatus::Pending)->count(),
        ];
    }

    public static function pendingCount(): int
    {
        return array_sum(self::pending());
    }
}
