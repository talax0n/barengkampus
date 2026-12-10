<?php

namespace Database\Factories;

use App\Enums\Direction;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

class RideScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'driver_id' => User::factory()->approvedDriver(),
            'vehicle_id' => fn (array $a) => Vehicle::where('user_id', $a['driver_id'])->value('id'),
            'direction' => Direction::ToCampus,
            'lat' => config('campus.lat') + 0.05,
            'lng' => config('campus.lng'),
            'area_label' => 'Gading Serpong',
            'days' => [1, 3],
            'time' => '07:00',
            'seats_offered' => 1,
            'women_only' => false,
            'fuel_per_seat' => 2000,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonths(4)->toDateString(),
            'active' => true,
        ];
    }
}
