<?php

namespace Database\Factories;

use App\Models\GridPreference;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GridPreference>
 */
class GridPreferenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'grid' => 'admin.restaurants-grid',
            'hidden_columns' => [],
        ];
    }
}
