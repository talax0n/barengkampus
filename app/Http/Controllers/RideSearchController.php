<?php

namespace App\Http\Controllers;

use App\Enums\Direction;
use App\Queries\RideSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RideSearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $data = $request->validate([
            'direction' => ['nullable', Rule::enum(Direction::class)],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'at' => ['nullable', 'date'],
        ]);
        $user = $request->user();
        $direction = Direction::tryFrom($data['direction'] ?? '') ?? Direction::ToCampus;
        $lat = $data['lat'] ?? $user->home_lat;
        $lng = $data['lng'] ?? $user->home_lng;
        $at = isset($data['at']) ? Carbon::parse($data['at']) : now()->addMinutes(30)->startOfMinute();

        $rides = $lat !== null ? RideSearch::for($user, $direction, (float) $lat, (float) $lng, $at) : collect();

        return view('rides.search', compact('rides', 'direction', 'lat', 'lng', 'at'));
    }
}
