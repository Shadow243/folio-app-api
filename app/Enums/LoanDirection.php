<?php

declare(strict_types=1);

namespace App\Enums;

enum LoanDirection: string
{
    case Borrowed = 'borrowed'; // je dois (j'ai emprunté)
    case Lent     = 'lent';    // on me doit (j'ai prêté)

    public function label(): string
    {
        return match($this) {
            self::Borrowed => 'Je dois',
            self::Lent     => 'On me doit',
        };
    }

    public function icon(): string
    {
        return match($this) {
            self::Borrowed => 'arrow-up-circle',
            self::Lent     => 'arrow-down-circle',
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
