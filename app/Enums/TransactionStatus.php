<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionStatus: string
{
    case PendingApproval = 'pending_approval';
    case Approved        = 'approved';
    case Rejected        = 'rejected';

    public function label(): string
    {
        return match($this) {
            self::PendingApproval => "En attente d'approbation",
            self::Approved        => 'Approuvée',
            self::Rejected        => 'Rejetée',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PendingApproval => 'warning',
            self::Approved        => 'success',
            self::Rejected        => 'danger',
        };
    }

    public function isPending(): bool
    {
        return $this === self::PendingApproval;
    }

    public function isApproved(): bool
    {
        return $this === self::Approved;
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
