<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    private const COLORS = ['#2563EB', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#06B6D4'];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = fake()->randomElement(AccountType::cases());
        $initial = fake()->numberBetween(0, 50000_00); // centimes

        return [
            'organisation_id' => Organisation::factory(),
            'name'            => match ($type) {
                AccountType::Bank        => fake()->randomElement(['Compte Courant', 'Compte Épargne', 'BNP Paribas', 'Crédit Agricole']),
                AccountType::MobileMoney => fake()->randomElement(['MTN MoMo', 'Orange Money', 'Moov Money', 'Wave']),
                AccountType::Cash        => fake()->randomElement(['Caisse Principale', 'Caisse Secondaire', 'Petite Caisse']),
            },
            'type'            => $type,
            'currency'        => fake()->randomElement(['XAF', 'EUR', 'USD', 'XOF']),
            'balance'         => $initial,
            'initial_balance' => $initial,
            'icon'            => $type->icon(),
            'color'           => fake()->randomElement(self::COLORS),
            'description'     => fake()->optional(0.4)->sentence(),
            'is_active'       => true,
            'created_by'      => User::factory(),
        ];
    }

    public function bank(): static
    {
        return $this->state(['type' => AccountType::Bank, 'name' => 'Compte Bancaire']);
    }

    public function mobileMoney(): static
    {
        return $this->state(['type' => AccountType::MobileMoney, 'name' => 'MTN MoMo']);
    }

    public function cash(): static
    {
        return $this->state(['type' => AccountType::Cash, 'name' => 'Caisse']);
    }

    public function empty(): static
    {
        return $this->state(['balance' => 0, 'initial_balance' => 0]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
