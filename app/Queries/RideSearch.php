<?php

namespace App\Queries;

use App\Enums\Direction;
use App\Enums\RideStatus;
use App\Enums\VerificationStatus;
use App\Models\Ride;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class RideSearch
{
    /** @return Collection<int, Ride> each with a `pickup_km` attribute, nearest first */
    public static function for(User $passenger, Direction $direction, float $lat, float $lng, CarbonInterface $at): Collection
    {
        $window = config('rideshare.time_window_minutes');
        $distance = 'ST_Distance_Sphere(POINT(rides.lng, rides.lat), POINT(?, ?))';

        return Ride::query()
            ->select('rides.*')
            ->selectRaw("ROUND($distance / 1000, 2) as pickup_km", [$lng, $lat])
            ->with(['driver', 'vehicle'])
            ->where('rides.direction', $direction)
            ->where('rides.status', RideStatus::Open)
            ->whereBetween('rides.departure_at', [$at->copy()->subMinutes($window), $at->copy()->addMinutes($window)])
            ->where('rides.departure_at', '>', now())
            ->whereRaw("$distance <= ?", [$lng, $lat, config('rideshare.match_radius_km') * 1000])
            ->whereRaw("rides.seats_offered > (select count(*) from ride_requests where ride_requests.ride_id = rides.id and ride_requests.status = 'accepted')")
            ->where('rides.driver_id', '!=', $passenger->id)
            ->whereNotIn('rides.driver_id', $passenger->blockedIdsBothWays())
            ->whereHas('driver', fn ($q) => $q->whereNull('suspended_at'))
            ->whereHas('vehicle', fn ($q) => $q->where('status', VerificationStatus::Approved))
            ->when(! $passenger->isFemale(), fn ($q) => $q->where('rides.women_only', false))
            ->orderBy('pickup_km')
            ->get()
            ->each(fn (Ride $r) => $r->pickup_km = (float) $r->pickup_km);
    }
}
