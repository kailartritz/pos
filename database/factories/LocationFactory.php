<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\ListItem;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Leaves display_order out, so each new location goes after the restaurant's other locations.
 *
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'area_id' => Area::factory(),
            // One of the location types the migrations created.
            'location_type_id' => fn (): string => ListItem::query()->forList(ListItem::LocationTypes)->active()->inRandomOrder()->value('id'),
            'name' => (string) fake()->unique()->numberBetween(1, 999),
            'seats' => fake()->numberBetween(1, 8),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
