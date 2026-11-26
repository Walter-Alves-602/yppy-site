<?php

namespace App\Enums;

/**
 * Situação de curadoria de obras, capítulos, edições e pedidos de autor.
 * Só "approved" aparece no site público.
 */
enum ReviewStatus: string
{
    /** O autor ainda está preparando; não foi enviado. */
    case Draft = 'draft';

    /** Enviado e aguardando curador/admin. */
    case Pending = 'pending';

    case Approved = 'approved';

    /** Recusado, com observação do curador; o autor pode ajustar e reenviar. */
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Pending => 'Aguardando curadoria',
            self::Approved => 'Aprovado',
            self::Rejected => 'Recusado',
        };
    }
}
