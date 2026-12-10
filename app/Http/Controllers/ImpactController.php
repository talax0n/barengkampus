<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Enums\RequestStatus;
use App\Enums\RideStatus;
use App\Enums\VerificationStatus;
use App\Models\DriverProfile;
use App\Models\Report;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\ImpactStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImpactController extends Controller
{
    public function landing(): View
    {
        return view('welcome', ['totals' => ImpactStats::totals()]);
    }

    public function index(): View
    {
        return view('impact.index', [
            'totals' => ImpactStats::totals(),
            'weekly' => ImpactStats::weekly(),
            'leaderboard' => ImpactStats::facultyLeaderboard(),
        ]);
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'mine' => ImpactStats::totals($user),
            'upcomingAsPassenger' => $user->rideRequests()->where('status', RequestStatus::Accepted)
                ->whereHas('ride', fn ($q) => $q->whereIn('status', [RideStatus::Open, RideStatus::Full, RideStatus::InProgress]))
                ->with('ride.driver', 'ride.vehicle')->get()->pluck('ride'),
            'upcomingAsDriver' => $user->ridesAsDriver()->whereIn('status', [RideStatus::Open, RideStatus::Full, RideStatus::InProgress])
                ->withCount(['requests as pending_count' => fn ($q) => $q->where('status', RequestStatus::Pending)])
                ->with('driver', 'vehicle')->orderBy('departure_at')->limit(5)->get(),
            'rating' => $user->averageRating(),
        ]);
    }

    public function admin(): View
    {
        return view('admin.index', [
            'totals' => ImpactStats::totals(),
            'pendingDrivers' => DriverProfile::where('status', VerificationStatus::Pending)->count(),
            'pendingVehicles' => Vehicle::where('status', VerificationStatus::Pending)->count(),
            'openReports' => Report::where('status', ReportStatus::Open)->count(),
            'students' => User::count(),
            'activeRides' => Ride::whereIn('status', [RideStatus::Open, RideStatus::Full])->where('departure_at', '>', now())->count(),
            'weekly' => ImpactStats::weekly(),
        ]);
    }
}
