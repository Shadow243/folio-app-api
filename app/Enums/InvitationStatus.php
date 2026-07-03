<?php

declare(strict_types=1);

namespace App\Enums;

enum InvitationStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Left = 'left';

    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Invité',
            self::Active => 'Actif',
            self::Left => 'Parti',
        };
    }
}
