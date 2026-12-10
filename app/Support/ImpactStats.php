<?php

namespace App\Support;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ImpactStats
{
    /** @return array{trips: int, km: float, co2_kg: float, money_rp: int} */
    public static function totals(?User $user = null): array
    {
        $row = Trip::query()
            ->when($user, fn ($q) => $q->where('passenger_id', $user->id))
            ->selectRaw('count(*) as trips, coalesce(sum(distance_km),0) as km, coalesce(sum(co2_saved_kg),0) as co2, coalesce(sum(money_saved_rp),0) as money')
            ->first();

        return [
            'trips' => (int) $row->trips,
            'km' => round((float) $row->km, 2),
            'co2_kg' => round((float) $row->co2, 2),
            'money_rp' => (int) $row->money,
        ];
    }

    /** @return array<int, array{week: string, label: string, co2_kg: float}> oldest first */
    public static function weekly(int $weeks = 12): array
    {
        $start = now()->startOfWeek()->subWeeks($weeks - 1);
        $byWeek = Trip::where('completed_at', '>=', $start)->get(['completed_at', 'co2_saved_kg'])
            ->groupBy(fn (Trip $t) => $t->completed_at->format('o-\WW'))
            ->map(fn (Collection $g) => $g->sum('co2_saved_kg'));

        return collect(range(0, $weeks - 1))->map(function (int $i) use ($start, $byWeek) {
            $week = $start->copy()->addWeeks($i);
            $key = $week->format('o-\WW');

            return ['week' => $key, 'label' => $week->format('j M'), 'co2_kg' => round((float) ($byWeek[$key] ?? 0), 2)];
        })->all();
    }

    /** @return Collection<int, object{name: string, co2_kg: float, trips: int}> */
    public static function facultyLeaderboard(int $limit = 10): Collection
    {
        return DB::table('trips')
            ->join('users', 'users.id', '=', 'trips.passenger_id')
            ->join('faculties', 'faculties.id', '=', 'users.faculty_id')
            ->groupBy('faculties.id', 'faculties.name')
            ->selectRaw('faculties.name as name, sum(trips.co2_saved_kg) as co2_kg, count(*) as trips')
            ->orderByDesc('co2_kg')
            ->limit($limit)
            ->get()
            ->each(function ($row) {
                $row->co2_kg = (float) $row->co2_kg;
                $row->trips = (int) $row->trips;
            });
    }
}
