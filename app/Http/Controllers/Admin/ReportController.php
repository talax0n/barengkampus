<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('admin.reports.index', [
            'reports' => Report::with('reporter', 'reported', 'ride')->orderByRaw("status = 'open' desc")->latest()->paginate(20),
        ]);
    }

    public function decide(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([ReportStatus::Dismissed->value, ReportStatus::Actioned->value])],
            'suspend' => ['boolean'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);
        $report->update(['status' => $data['status'], 'admin_note' => $data['admin_note'] ?? null]);
        if ($data['status'] === ReportStatus::Actioned->value && $request->boolean('suspend')) {
            $report->reported->forceFill(['suspended_at' => now()])->save();
        }

        return back()->with('status', 'Report '.$data['status'].'.');
    }
}
