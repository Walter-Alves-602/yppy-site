<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Recusa pela curadoria: motivos padronizados (definidos pela CEO) + observação opcional.
 * Os motivos marcados vão no e-mail automático ao autor.
 */
final class Rejection
{
    public const REASONS = [
        'privacy' => 'É inadequado à nossa política de privacidade.',
        'terms' => 'Não é compatível com os nossos termos de uso.',
        'illegible' => 'Está ilegível.',
        'writing' => 'Muitos erros de escrita.',
        'unintelligible' => 'Está ininteligível.',
    ];

    /**
     * Valida motivos e observação: pelo menos um dos dois.
     *
     * @return array{reasons: list<string>, notes: ?string}
     */
    public static function validate(Request $request): array
    {
        $data = $request->validate([
            'reasons' => ['array'],
            'reasons.*' => [Rule::in(array_keys(self::REASONS))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $reasons = array_values(array_unique($data['reasons'] ?? []));
        $notes = isset($data['notes']) && trim($data['notes']) !== '' ? trim($data['notes']) : null;

        if ($reasons === [] && $notes === null) {
            throw ValidationException::withMessages([
                'notes' => 'Marque pelo menos um motivo ou escreva uma observação: o autor recebe por e-mail.',
            ]);
        }

        return ['reasons' => $reasons, 'notes' => $notes];
    }

    /**
     * Texto da recusa (motivos + observação) para guardar e mostrar ao autor.
     *
     * @param  list<string>  $reasons
     */
    public static function summary(array $reasons, ?string $notes): string
    {
        $lines = array_map(fn (string $r) => '- '.(self::REASONS[$r] ?? $r), $reasons);
        if ($notes) {
            $lines[] = $notes;
        }

        return implode("\n", $lines);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (string $value, string $label) => ['value' => $value, 'label' => $label], array_keys(self::REASONS), self::REASONS);
    }
}
