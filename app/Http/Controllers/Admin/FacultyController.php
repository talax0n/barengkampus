<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faculty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function index(): View
    {
        return view('admin.faculties.index', ['faculties' => Faculty::withCount('users')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Faculty::create($request->validate(['name' => ['required', 'string', 'max:100', 'unique:faculties,name']]));

        return back()->with('status', 'Faculty added.');
    }

    public function update(Request $request, Faculty $faculty): RedirectResponse
    {
        $faculty->update($request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('faculties', 'name')->ignore($faculty)]]));

        return back()->with('status', 'Faculty renamed.');
    }
}
