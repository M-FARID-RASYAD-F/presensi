<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HolidayType;
use App\Models\Holiday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('-1 year', '+1 year')->format('Y-m-d'),
            'name' => 'Libur '.fake()->words(2, true),
            'type' => fake()->randomElement(HolidayType::values()),
            'description' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the holiday is a national holiday.
     */
    public function national(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => HolidayType::Nasional,
        ]);
    }
}
