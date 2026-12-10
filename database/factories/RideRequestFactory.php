<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RideRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ride_id' => Ride::factory(),
            'passenger_id' => User::factory(),
            'lat' => config('campus.lat') + 0.05,
            'lng' => config('campus.lng'),
            'distance_km' => 5.56,
            'status' => RequestStatus::Pending,
        ];
    }
}
