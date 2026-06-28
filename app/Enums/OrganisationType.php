<?php

declare(strict_types=1);

namespace App\Enums;

enum OrganisationType: string
{
    case Family      = 'family';
    case Business    = 'business';
    case Association = 'association';

    public function label(): string
    {
        return match($this) {
            self::Family      => 'Famille',
            self::Business    => 'Entreprise',
            self::Association => 'Association',
        };
    }

    public function description(): string
    {
        return match($this) {
            self::Family      => 'Gestion financière familiale',
            self::Business    => 'Comptabilité de petite entreprise',
            self::Association => 'Finances associatives et cotisations',
        };
    }

    /** @return list<array{value: string, label: string, description: string}> */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => [
                'value'       => $case->value,
                'label'       => $case->label(),
                'description' => $case->description(),
            ],
            self::cases(),
        );
    }
}
