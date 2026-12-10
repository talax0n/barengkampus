<?php

namespace App\Http\Controllers;

use App\Models\Ride;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RideLifecycleController extends Controller
{
    public function start(Request $request, Ride $ride): RedirectResponse
    {
        $this->authorizeDriver($request, $ride);
        $ride->start();

        return back()->with('status', 'Ride started. Drive safe!');
    }

    public function complete(Request $request, Ride $ride): RedirectResponse
    {
        $this->authorizeDriver($request, $ride);
        $trips = $ride->complete();

        return back()->with('status', 'Ride completed. '.number_format($trips->sum('co2_saved_kg'), 2).' kg CO₂ saved.');
    }

    public function cancel(Request $request, Ride $ride): RedirectResponse
    {
        $this->authorizeDriver($request, $ride);
        $ride->cancel();

        return back()->with('status', 'Ride cancelled. Passengers have been told.');
    }

    private function authorizeDriver(Request $request, Ride $ride): void
    {
        abort_unless($request->user()->id === $ride->driver_id, 403);
    }
}
