<?php

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Http\Requests\StoreVehicleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DriverApplicationController extends Controller
{
    public function create(Request $request): View
    {
        return view('driver.apply', ['profile' => $request->user()->driverProfile]);
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        $request->validate([
            'sim' => StoreVehicleRequest::DOCUMENT_RULES,
            'ktm' => StoreVehicleRequest::DOCUMENT_RULES,
        ]);
        $user = $request->user();

        if ($user->driverProfile && $user->driverProfile->status !== VerificationStatus::Rejected) {
            throw ValidationException::withMessages(['sim' => 'You already applied. Check the status below.']);
        }

        DB::transaction(function () use ($request, $user) {
            $user->driverProfile()->updateOrCreate([], [
                'sim_path' => $request->file('sim')->store('documents', 'local'),
                'ktm_path' => $request->file('ktm')->store('documents', 'local'),
                'status' => VerificationStatus::Pending,
                'admin_note' => null,
                'reviewed_at' => null,
            ]);
            $user->vehicles()->create($request->vehicleAttributes());
        });

        return redirect()->route('driver.apply')->with('status', 'Application sent. An admin will review your documents.');
    }
}
