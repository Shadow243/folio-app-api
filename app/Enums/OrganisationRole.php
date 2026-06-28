<?php

declare(strict_types=1);

namespace App\Enums;

enum OrganisationRole: string
{
    case Admin  = 'admin';
    case Member = 'member';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match($this) {
            self::Admin  => 'Administrateur',
            self::Member => 'Membre',
            self::Viewer => 'Observateur',
        };
    }

    public function canWrite(): bool
    {
        return in_array($this, [self::Admin, self::Member], strict: true);
    }

    public function canManageMembers(): bool
    {
        return $this === self::Admin;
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
