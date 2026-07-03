<?php

declare(strict_types=1);

namespace App\Enums;

enum ContributionType: string
{
    case Cotisation = 'cotisation';
    case Tontine = 'tontine';

    public function label(): string
    {
        return match ($this) {
            self::Cotisation => 'Cotisation',
            self::Tontine => 'Tontine',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Cotisation => 'Chaque membre paie une contribution périodique au groupe.',
            self::Tontine => 'Chaque cycle, un membre reçoit la totalité des cotisations.',
        };
    }
}
