<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    public const REASONS = [
        'unsafe_driving' => 'Unsafe driving',
        'harassment' => 'Harassment or inappropriate behaviour',
        'no_show' => 'Did not show up',
        'overcharging' => 'Asked for more than the fuel share',
        'fake_identity' => 'Fake identity or documents',
        'other' => 'Other',
    ];

    public function create(Request $request, User $user): View
    {
        return view('reports.create', ['reported' => $user, 'rideId' => $request->integer('ride') ?: null, 'reasons' => self::REASONS]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['reason' => 'You cannot report yourself.']);
        }
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(self::REASONS))],
            'body' => ['required', 'string', 'max:2000'],
            'ride_id' => ['nullable', 'exists:rides,id'],
        ]);

        Report::create([...$data, 'reporter_id' => $request->user()->id, 'reported_id' => $user->id]);

        return redirect()->route('dashboard')->with('status', 'Report sent. Campus admins will review it.');
    }
}
