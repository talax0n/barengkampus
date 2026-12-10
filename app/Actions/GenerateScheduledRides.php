<?php

namespace App\Actions;

use App\Enums\VerificationStatus;
use App\Models\Ride;
use App\Models\RideSchedule;
use Carbon\CarbonInterface;

class GenerateScheduledRides
{
    /** Creates rides for active schedules from $today through today + schedule_days_ahead. Safe to rerun. */
    public static function run(CarbonInterface $today, ?RideSchedule $only = null): int
    {
        $from = $today->copy()->startOfDay();
        $until = $from->copy()->addDays(config('rideshare.schedule_days_ahead'));

        $schedules = RideSchedule::query()
            ->when($only, fn ($q) => $q->whereKey($only->id))
            ->where('active', true)
            ->whereDate('starts_on', '<=', $until)
            ->whereDate('ends_on', '>=', $from)
            ->whereHas('driver', fn ($q) => $q->whereNull('suspended_at'))
            ->whereHas('vehicle', fn ($q) => $q->where('status', VerificationStatus::Approved))
            ->get();

        $created = 0;
        foreach ($schedules as $schedule) {
            for ($day = $from->copy(); $day->lte($until); $day->addDay()) {
                $departure = $day->copy()->setTimeFromTimeString($schedule->time);
                if (! in_array($day->isoWeekday(), $schedule->days, true)
                    || $day->lt($schedule->starts_on) || $day->gt($schedule->ends_on) || $departure->lte(now())) {
                    continue;
                }
                $ride = Ride::firstOrCreate(
                    ['schedule_id' => $schedule->id, 'departure_at' => $departure],
                    [
                        'driver_id' => $schedule->driver_id,
                        'vehicle_id' => $schedule->vehicle_id,
                        'direction' => $schedule->direction,
                        'lat' => $schedule->lat,
                        'lng' => $schedule->lng,
                        'area_label' => $schedule->area_label,
                        'distance_km' => \App\Support\Geo::kmToCampus($schedule->lat, $schedule->lng),
                        'seats_offered' => $schedule->seats_offered,
                        'women_only' => $schedule->women_only,
                        'fuel_per_seat' => $schedule->fuel_per_seat,
                    ],
                );
                $created += (int) $ride->wasRecentlyCreated;
            }
        }

        return $created;
    }
}
