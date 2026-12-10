<?php

namespace App\Support;

use App\Enums\VehicleType;

class Impact
{
    public static function fuelCapPerSeat(VehicleType $type, float $km): int
    {
        return (int) round($km * config('rideshare.fuel_rate_per_km')[$type->value]);
    }

    public static function co2SavedKg(VehicleType $type, float $km): float
    {
        return round($km * config('rideshare.co2_kg_per_km')[$type->value], 2);
    }

    public static function ojolFare(float $km): int
    {
        return (int) round(config('rideshare.ojol_base_fare') + config('rideshare.ojol_per_km') * $km);
    }

    public static function moneySaved(float $km, int $fuelPaid): int
    {
        return max(0, self::ojolFare($km) - $fuelPaid);
    }
}
