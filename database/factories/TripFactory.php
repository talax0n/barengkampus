<?php

namespace Database\Factories;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TripFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ride_id' => Ride::factory(),
            'passenger_id' => User::factory(),
            'distance_km' => 10,
            'co2_saved_kg' => 1.0,
            'money_saved_rp' => 30000,
            'completed_at' => now(),
        ];
    }
}
