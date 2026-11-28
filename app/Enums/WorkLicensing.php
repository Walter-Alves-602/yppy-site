<?php

namespace App\Enums;

/**
 * Vínculo da obra com a Yppy (separa as duas seções do catálogo).
 * Produção independente = área "Yppy Reader": obras não licenciadas, publicadas por curadoria.
 */
enum WorkLicensing: string
{
    case Licensed = 'licensed';
    case Independent = 'independent';

    public function label(): string
    {
        return match ($this) {
            self::Licensed => 'Obra licenciada',
            self::Independent => 'Produção independente',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $l) => ['value' => $l->value, 'label' => $l->label()], self::cases());
    }
}
