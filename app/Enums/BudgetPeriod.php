<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\Carbon;

enum BudgetPeriod: string
{
    case Monthly = 'monthly';
    case Weekly = 'weekly';
    case Annual = 'annual';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Mensuel',
            self::Weekly => 'Hebdomadaire',
            self::Annual => 'Annuel',
            self::Custom => 'Personnalisé',
        };
    }

    /** @return array{start: Carbon, end: Carbon} */
    public function dates(?string $startDate = null, ?string $endDate = null): array
    {
        return match ($this) {
            self::Monthly => ['start' => now()->startOfMonth(), 'end' => now()->endOfMonth()],
            self::Weekly => ['start' => now()->startOfWeek(),  'end' => now()->endOfWeek()],
            self::Annual => ['start' => now()->startOfYear(),  'end' => now()->endOfYear()],
            self::Custom => [
                'start' => Carbon::parse($startDate ?? now()),
                'end' => Carbon::parse($endDate ?? now()->endOfMonth()),
            ],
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
