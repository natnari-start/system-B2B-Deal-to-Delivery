<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'ทดสอบ '.fake()->unique()->numberBetween(1, 99999), 'email' => fake()->unique()->safeEmail(), 'password' => 'password1', 'is_owner' => false, 'is_active' => true, 'must_change_password' => false];
    }

    public function owner(): static
    {
        return $this->state(['is_owner' => true]);
    }
}
