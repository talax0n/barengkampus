<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController extends Controller
{
    public function index(Request $request): View
    {
        $me = $request->user()->id;
        $trips = Trip::with(['ride.driver', 'ride.vehicle', 'passenger', 'reviews'])
            ->where(fn ($q) => $q->where('passenger_id', $me)->orWhereHas('ride', fn ($r) => $r->where('driver_id', $me)))
            ->latest('completed_at')->paginate(15);

        return view('trips.index', compact('trips', 'me'));
    }
}
