<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BlockController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['block' => 'You cannot block yourself.']);
        }
        $request->user()->blocks()->syncWithoutDetaching([$user->id]);

        return back()->with('status', "{$user->name} is blocked. You won't see each other's rides.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->user()->blocks()->detach($user->id);

        return back()->with('status', "{$user->name} is unblocked.");
    }
}
