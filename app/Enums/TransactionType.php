<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionType: string
{
    case Income   = 'income';
    case Expense  = 'expense';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match($this) {
            self::Income   => 'Revenu',
            self::Expense  => 'Dépense',
            self::Transfer => 'Transfert',
        };
    }

    public function isDebit(): bool
    {
        return $this === self::Expense;
    }

    public function isCredit(): bool
    {
        return $this === self::Income;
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
