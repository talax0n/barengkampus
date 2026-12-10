<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRideRequest;
use App\Models\Ride;
use App\Support\Impact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RideController extends Controller
{
    public function mine(Request $request): View
    {
        $rides = $request->user()->ridesAsDriver()->with('vehicle')
            ->withCount(['requests as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->orderByRaw("status in ('open','full','in_progress') desc")->orderBy('departure_at')
            ->paginate(15);

        return view('rides.mine', compact('rides'));
    }

    public function create(Request $request): View
    {
        return view('rides.create', [
            'vehicles' => $request->user()->vehicles()->approved()->get(),
            'rates' => config('rideshare.fuel_rate_per_km'),
        ]);
    }

    public function store(StoreRideRequest $request): RedirectResponse
    {
        $ride = $request->user()->ridesAsDriver()->create([
            ...$request->rideAttributes(),
            'departure_at' => $request->date('departure_at'),
        ]);

        return redirect()->route('rides.show', $ride)->with('status', 'Ride posted. Passengers nearby can now request a seat.');
    }

    public function show(Request $request, Ride $ride): View
    {
        $ride->load(['driver.faculty', 'vehicle', 'requests.passenger']);
        $viewer = $request->user();
        abort_if($ride->women_only && ! $viewer->isFemale() && $viewer->id !== $ride->driver_id && ! $viewer->isAdmin(), 404);

        return view('rides.show', [
            'ride' => $ride,
            'isDriver' => $viewer->id === $ride->driver_id,
            'myRequest' => $ride->requests->where('passenger_id', $viewer->id)->sortByDesc('id')->first(),
            'co2PerPassenger' => Impact::co2SavedKg($ride->vehicle->type, $ride->distance_km),
            'pickupLat' => $request->query('lat', $viewer->home_lat),
            'pickupLng' => $request->query('lng', $viewer->home_lng),
        ]);
    }
}
