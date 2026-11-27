<?php

namespace App\Enums;

/**
 * Andamento da publicação da obra (independe da curadoria).
 */
enum WorkStatus: string
{
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Hiatus = 'hiatus';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Ongoing => 'Em andamento',
            self::Completed => 'Concluída',
            self::Hiatus => 'Em pausa',
            self::Cancelled => 'Cancelada',
        };
    }
}
