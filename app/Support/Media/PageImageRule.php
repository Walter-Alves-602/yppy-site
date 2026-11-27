<?php

namespace App\Support\Media;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Limita megapixels de imagens enviadas: o servidor abre a imagem inteira em
 * memória (GD) para converter, e uma página em resolução de impressão estoura o limite.
 */
class PageImageRule implements ValidationRule
{
    public const MAX_MEGAPIXELS = 40;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! ($size = @getimagesize($value->getRealPath()))) {
            return;
        }

        if (self::MAX_MEGAPIXELS * 1_000_000 < $size[0] * $size[1]) {
            $fail(sprintf(
                '%s tem %s × %s pixels. Envie uma versão com até %d megapixels (ex.: 4000 × 6000).',
                $value->getClientOriginalName(),
                number_format($size[0], 0, ',', '.'),
                number_format($size[1], 0, ',', '.'),
                self::MAX_MEGAPIXELS,
            ));
        }
    }
}
