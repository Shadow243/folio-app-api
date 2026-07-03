<?php

declare(strict_types=1);

namespace App\Enums;

enum MessageType: string
{
    case Text = 'text';
    case Poll = 'poll';
    case System = 'system';
    case Attachment = 'attachment';
    case Share = 'share';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Texte',
            self::Poll => 'Sondage',
            self::System => 'Système',
            self::Attachment => 'Pièce jointe',
            self::Share => 'Partage',
        };
    }
}
