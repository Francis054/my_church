<?php

namespace Database\Factories;

use App\Models\Church;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Church>
 */
class ChurchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->lastName().' Chapel',
            'head_pastor' => fake()->name(),
            'phone_number' => fake()->numerify('02########'),
            'location' => 'Accra',
            'address' => fake()->streetAddress(),
        ];
    }
}
