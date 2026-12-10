<?php

namespace Tests\Unit;

use App\Enums\VehicleType;
use App\Support\Impact;
use Tests\TestCase;

class ImpactTest extends TestCase
{
    public function test_fuel_cap_per_seat_uses_rate_per_vehicle_type(): void
    {
        $this->assertSame(5000, Impact::fuelCapPerSeat(VehicleType::Motor, 10));
        $this->assertSame(10000, Impact::fuelCapPerSeat(VehicleType::Car, 10));
    }

    public function test_co2_saved_uses_factor_per_vehicle_type(): void
    {
        $this->assertSame(1.0, Impact::co2SavedKg(VehicleType::Motor, 10));
        $this->assertSame(2.0, Impact::co2SavedKg(VehicleType::Car, 10));
    }

    public function test_ojol_fare_and_money_saved(): void
    {
        $this->assertSame(35000, Impact::ojolFare(10));
        $this->assertSame(30000, Impact::moneySaved(10, 5000));
    }

    public function test_money_saved_never_negative(): void
    {
        $this->assertSame(0, Impact::moneySaved(0.5, 999999));
    }
}
