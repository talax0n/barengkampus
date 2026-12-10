<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(Request $request, Trip $trip): RedirectResponse
    {
        $me = $request->user()->id;
        $driverId = $trip->ride->driver_id;
        abort_unless(in_array($me, [$trip->passenger_id, $driverId], true), 403);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        if ($trip->reviews()->where('reviewer_id', $me)->exists()) {
            throw ValidationException::withMessages(['rating' => 'You already rated this trip.']);
        }

        $trip->reviews()->create([
            ...$data,
            'reviewer_id' => $me,
            'reviewee_id' => $me === $driverId ? $trip->passenger_id : $driverId,
        ]);

        return back()->with('status', 'Thanks for rating!');
    }
}
