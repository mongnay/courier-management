<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class CourierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'          => fake()->name(),
            'email'         => fake()->unique()->safeEmail(),
            'phone'         => fake()->numerify('08##########'),
            'nik'           => fake()->unique()->numerify('################'),
            'level'         => fake()->numberBetween(1, 5),
            'vehicle_type'  => fake()->randomElement(['motor', 'mobil', 'sepeda']),
            'vehicle_plate' => strtoupper(fake()->bothify('?? #### ???')),
            'status'        => fake()->randomElement(['active', 'inactive', 'suspended']),
            'joined_at'     => fake()->dateTimeBetween('-3 years', 'now')->format('Y-m-d'),
        ];
    }
}
