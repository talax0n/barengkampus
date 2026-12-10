<?php

namespace Database\Factories;

use App\Enums\Direction;
use App\Enums\RideStatus;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Factories\Factory;

class RideFactory extends Factory
{
    public function definition(): array
    {
        $lat = config('campus.lat') + 0.05;
        $lng = config('campus.lng');

        return [
            'driver_id' => User::factory()->approvedDriver(),
            'vehicle_id' => fn (array $a) => Vehicle::where('user_id', $a['driver_id'])->value('id')
                ?? Vehicle::factory()->create(['user_id' => $a['driver_id']])->id,
            'direction' => Direction::ToCampus,
            'lat' => $lat,
            'lng' => $lng,
            'area_label' => 'Gading Serpong',
            'distance_km' => fn (array $a) => Geo::kmToCampus($a['lat'], $a['lng']),
            'departure_at' => now()->addDay()->setTime(7, 0),
            'seats_offered' => 1,
            'women_only' => false,
            'fuel_per_seat' => 2000,
            'status' => RideStatus::Open,
        ];
    }
}
