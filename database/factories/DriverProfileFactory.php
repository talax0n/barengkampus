<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DriverProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'sim_path' => 'documents/sim.jpg',
            'ktm_path' => 'documents/ktm.jpg',
            'status' => VerificationStatus::Approved,
            'reviewed_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => VerificationStatus::Pending, 'reviewed_at' => null]);
    }
}
