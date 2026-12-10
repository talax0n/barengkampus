<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class FacultyFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'School of '.fake()->unique()->word().' '.fake()->numberBetween(1, 99999)];
    }
}
