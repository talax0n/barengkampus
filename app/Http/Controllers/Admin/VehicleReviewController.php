<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleReviewController extends Controller
{
    use ReviewDecision;

    public function index(): View
    {
        return view('admin.vehicles.index', [
            'vehicles' => Vehicle::with('user')->orderByRaw("status = 'pending' desc")->latest()->paginate(20),
        ]);
    }

    public function decide(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update($this->decision($request));

        return back()->with('status', "Vehicle {$vehicle->plate} marked {$vehicle->status->value}.");
    }
}
