<?php

namespace App\Http\Controllers;

use App\Models\Ride;
use App\Models\RideRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RideRequestController extends Controller
{
    public function mine(Request $request): View
    {
        return view('requests.mine', [
            'requests' => $request->user()->rideRequests()->with('ride.driver', 'ride.vehicle')->latest()->paginate(15),
        ]);
    }

    public function store(Request $request, Ride $ride): RedirectResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        $ride->requestSeat($request->user(), (float) $data['lat'], (float) $data['lng'], $data['note'] ?? null);

        return redirect()->route('rides.show', $ride)->with('status', 'Request sent. You\'ll be notified when the driver answers.');
    }

    public function accept(Request $request, RideRequest $rideRequest): RedirectResponse
    {
        $this->authorizeDriver($request, $rideRequest);
        $rideRequest->ride->accept($rideRequest);

        return back()->with('status', "Accepted {$rideRequest->passenger->name}.");
    }

    public function reject(Request $request, RideRequest $rideRequest): RedirectResponse
    {
        $this->authorizeDriver($request, $rideRequest);
        $rideRequest->ride->reject($rideRequest);

        return back()->with('status', 'Request declined.');
    }

    public function cancel(Request $request, RideRequest $rideRequest): RedirectResponse
    {
        abort_unless($request->user()->id === $rideRequest->passenger_id, 403);
        $rideRequest->ride->cancelRequest($rideRequest);

        return back()->with('status', 'Your request was cancelled.');
    }

    private function authorizeDriver(Request $request, RideRequest $rideRequest): void
    {
        abort_unless($request->user()->id === $rideRequest->ride->driver_id, 403);
    }
}
