<?php

declare(strict_types=1);

namespace App\Enums;

enum ParticipantRole: string
{
    case Owner = 'owner';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Administrateur',
            self::Member => 'Membre',
        };
    }
}
