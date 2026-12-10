<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('admin.users.index', [
            'users' => User::with('faculty')
                ->when($q, fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('nim', 'like', "%$q%")))
                ->orderBy('name')->paginate(25)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => 'You cannot suspend yourself.']);
        }
        $user->suspend();

        return back()->with('status', "{$user->name} suspended. Their upcoming rides were cancelled.");
    }

    public function unsuspend(User $user): RedirectResponse
    {
        $user->forceFill(['suspended_at' => null])->save();

        return back()->with('status', "{$user->name} reactivated.");
    }

    public function gender(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['gender' => ['required', Rule::enum(Gender::class)]]);
        $user->forceFill(['gender' => $data['gender']])->save();

        return back()->with('status', "Gender updated for {$user->name}.");
    }
}
