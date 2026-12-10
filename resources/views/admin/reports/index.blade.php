<x-app-layout>
    <x-slot name="title">Reports</x-slot>
    <x-page-header title="Admin" />
    @include('admin._tabs')
    <div class="space-y-3">
        @forelse ($reports as $report)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">{{ \App\Http\Controllers\ReportController::REASONS[$report->reason] ?? $report->reason }} <x-status :status="$report->status" class="ml-1" /></p>
                        <p class="text-sm text-slate-500">{{ $report->reporter->name }} reported <span class="font-medium text-slate-700">{{ $report->reported->name }}</span> ({{ $report->reported->email }}) · {{ $report->created_at->diffForHumans() }}
                            @if ($report->ride) · <a class="text-brand-700 hover:underline" href="{{ route('rides.show', $report->ride) }}">ride #{{ $report->ride_id }}</a>@endif
                            @if ($report->reported->isSuspended()) · <span class="font-medium text-red-600">suspended</span>@endif
                        </p>
                    </div>
                </div>
                <p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">{{ $report->body }}</p>
                @if ($report->status->value === 'open')
                    <form method="POST" action="{{ route('admin.reports.decide', $report) }}" class="mt-4 flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="admin_note" placeholder="Note (optional)" class="input w-56 py-1.5">
                        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="suspend" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500"> Suspend user</label>
                        <button name="status" value="dismissed" class="btn-secondary py-1.5">Dismiss</button>
                        <button name="status" value="actioned" class="btn-danger py-1.5">Take action</button>
                    </form>
                @elseif ($report->admin_note)
                    <p class="mt-2 text-xs text-slate-500">Admin note: {{ $report->admin_note }}</p>
                @endif
            </div>
        @empty
            <div class="card p-6 text-sm text-slate-500">No reports. 🎉</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
</x-app-layout>
