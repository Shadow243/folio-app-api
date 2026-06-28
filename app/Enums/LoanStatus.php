<?php

declare(strict_types=1);

namespace App\Enums;

enum LoanStatus: string
{
    case Active  = 'active';
    case Paid    = 'paid';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match($this) {
            self::Active  => 'En cours',
            self::Paid    => 'Remboursé',
            self::Overdue => 'En retard',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Active  => 'blue',
            self::Paid    => 'green',
            self::Overdue => 'red',
        };
    }

    public function isSettled(): bool
    {
        return $this === self::Paid;
    }

    /** @return list<array{value: string, label: string, color: string}> */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => [
                'value' => $case->value,
                'label' => $case->label(),
                'color' => $case->color(),
            ],
            self::cases(),
        );
    }
}
