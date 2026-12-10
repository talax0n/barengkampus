<?php

namespace App\Http\Controllers;

use App\Actions\GenerateScheduledRides;
use App\Http\Requests\StoreScheduleRequest;
use App\Models\RideSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RideScheduleController extends Controller
{
    public function index(Request $request): View
    {
        return view('schedules.index', [
            'schedules' => $request->user()->schedules()->with('vehicle')->latest()->get(),
            'vehicles' => $request->user()->vehicles()->approved()->get(),
            'rates' => config('rideshare.fuel_rate_per_km'),
        ]);
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $schedule = RideSchedule::create([...$request->scheduleAttributes(), 'driver_id' => $request->user()->id]);
        $count = GenerateScheduledRides::run(now(), $schedule);

        return redirect()->route('schedules.index')->with('status', "Schedule saved. {$count} ride(s) posted for the next week.");
    }

    public function toggle(Request $request, RideSchedule $schedule): RedirectResponse
    {
        abort_unless($schedule->driver_id === $request->user()->id, 403);
        $schedule->update(['active' => ! $schedule->active]);
        if ($schedule->active) {
            GenerateScheduledRides::run(now(), $schedule);
        }

        return back()->with('status', $schedule->active ? 'Schedule resumed.' : 'Schedule paused. Already-posted rides stay until you cancel them.');
    }
}
