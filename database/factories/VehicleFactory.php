<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => VehicleType::Motor,
            'plate' => 'B '.fake()->numberBetween(1000, 9999).' '.fake()->randomElement(['ABC', 'XYZ', 'KLM']),
            'model' => fake()->randomElement(['Honda Vario', 'Yamaha NMAX', 'Honda Beat']),
            'color' => fake()->safeColorName(),
            'seats' => 2,
            'stnk_path' => 'documents/stnk.jpg',
            'status' => VerificationStatus::Approved,
        ];
    }

    public function car(int $seats = 5): static
    {
        return $this->state(['type' => VehicleType::Car, 'seats' => $seats, 'model' => 'Toyota Avanza']);
    }

    public function pending(): static
    {
        return $this->state(['status' => VerificationStatus::Pending]);
    }
}
