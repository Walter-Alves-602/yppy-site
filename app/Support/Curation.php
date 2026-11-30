<?php

namespace App\Support;

use App\Enums\ReviewStatus;
use App\Models\AuthorApplication;
use App\Models\AuthorshipClaim;
use App\Models\Chapter;
use App\Models\Work;
use App\Models\WorkRevision;
use Illuminate\Validation\Rule;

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

    /** Mensagens das regras de classificação (mostradas ao curador). */
    public const CLASSIFICATION_MESSAGES = [
        'age_rating.required' => 'Defina a classificação indicativa para aprovar a obra.',
        'age_rating_reason.required_unless' => 'Explique a classificação (ex.: violência moderada, linguagem imprópria). Ela aparece para o leitor antes do conteúdo.',
        'licensing.required' => 'Informe o vínculo da obra: licenciada ou produção independente.',
    ];

    /**
     * Regras da classificação indicativa (curador/admin).
     * Para publicar, classificação e vínculo são obrigatórios e a justificativa só é dispensada em "Livre".
     * Área infantil só aceita obra com classificação Livre.
     *
     * @return array<string, mixed>
     */
    public static function classificationRules(bool $publishing, mixed $ageRating): array
    {
        return [
            'age_rating' => [$publishing ? 'required' : 'nullable', Rule::in(array_keys(self::AGE_RATINGS))],
            'age_rating_reason' => $publishing
                ? ['required_unless:age_rating,L', 'nullable', 'string', 'max:500']
                : ['nullable', 'string', 'max:500'],
            'is_kids' => ['boolean', function (string $attribute, mixed $value, \Closure $fail) use ($ageRating) {
                if ($value && (string) $ageRating !== 'L') {
                    $fail('Só obras com classificação Livre podem ir para a área infantil.');
                }
            }],
        ];
    }

    /**
     * @return array{works: int, chapters: int, revisions: int, applications: int, claims: int, flags: int}
     */
    public static function pending(): array
    {
        return [
            'works' => Work::where('review_status', ReviewStatus::Pending)->count(),
            'chapters' => Chapter::where('review_status', ReviewStatus::Pending)->count(),
            'revisions' => WorkRevision::where('status', ReviewStatus::Pending)->count(),
            'applications' => AuthorApplication::where('status', ReviewStatus::Pending)->count(),
            'claims' => AuthorshipClaim::where('status', ReviewStatus::Pending)->count(),
            'flags' => Chapter::whereNotNull('review_flag')->count(),
        ];
    }

    public static function pendingCount(): int
    {
        return array_sum(self::pending());
    }
}
