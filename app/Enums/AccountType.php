<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountType: string
{
    case Bank = 'bank';
    case MobileMoney = 'mobile_money';
    case Cash = 'cash';

    public function label(): string
    {
        return match($this) {
            self::Bank        => 'Compte Bancaire',
            self::MobileMoney => 'Mobile Money',
            self::Cash        => 'Caisse',
        };
    }

    public function icon(): string
    {
        return match($this) {
            self::Bank        => 'building-library',
            self::MobileMoney => 'device-phone-mobile',
            self::Cash        => 'banknotes',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }
}
