<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nickname' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'age_group' => 'adult',
        ];
    }
}
