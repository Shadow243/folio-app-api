<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrganisationType;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organisation>
 */
class OrganisationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = fake()->randomElement(OrganisationType::cases());

        return [
            'name'        => match ($type) {
                OrganisationType::Family      => 'Famille '.fake()->lastName(),
                OrganisationType::Business    => fake()->company(),
                OrganisationType::Association => 'Association '.fake()->words(2, true),
            },
            'type'        => $type,
            'description' => fake()->optional(0.6)->sentence(),
            'avatar'      => null,
            'locale'      => fake()->randomElement(['fr', 'en']),
            'is_active'   => true,
            'created_by'  => User::factory(),
            'updated_by'  => null,
        ];
    }

    public function family(): static
    {
        return $this->state(['type' => OrganisationType::Family, 'name' => 'Famille '.fake()->lastName()]);
    }

    public function business(): static
    {
        return $this->state(['type' => OrganisationType::Business, 'name' => fake()->company()]);
    }

    public function association(): static
    {
        return $this->state(['type' => OrganisationType::Association]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
