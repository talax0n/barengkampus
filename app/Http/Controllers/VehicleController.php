<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVehicleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        return view('vehicles.index', ['vehicles' => $request->user()->vehicles()->latest()->get()]);
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        abort_unless($request->user()->driverProfile, 403);
        $request->user()->vehicles()->create($request->vehicleAttributes());

        return redirect()->route('vehicles.index')->with('status', 'Vehicle added. It can be used once an admin approves its STNK.');
    }
}
