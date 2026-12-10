<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Notifications\DriverApplicationDecided;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverReviewController extends Controller
{
    use ReviewDecision;

    public function index(): View
    {
        return view('admin.drivers.index', [
            'profiles' => DriverProfile::with('user.faculty', 'user.vehicles')
                ->orderByRaw("status = 'pending' desc")->latest()->paginate(20),
        ]);
    }

    public function decide(Request $request, DriverProfile $profile): RedirectResponse
    {
        $profile->update([...$this->decision($request), 'reviewed_at' => now()]);
        $profile->user->notify(new DriverApplicationDecided($profile));

        return back()->with('status', "Driver {$profile->user->name} marked {$profile->status->value}.");
    }
}
