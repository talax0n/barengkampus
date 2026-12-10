<div class="mb-6 flex gap-1 overflow-x-auto border-b border-slate-200">
    @foreach (['admin.index' => 'Overview', 'admin.drivers.index' => 'Drivers', 'admin.vehicles.index' => 'Vehicles', 'admin.reports.index' => 'Reports', 'admin.users.index' => 'Users', 'admin.faculties.index' => 'Faculties'] as $name => $label)
        @if (Route::has($name))
            <a href="{{ route($name) }}" @class(['-mb-px border-b-2 px-4 py-2.5 text-sm font-medium whitespace-nowrap', 'border-brand-700 text-brand-800' => request()->routeIs($name), 'border-transparent text-slate-500 hover:text-slate-800' => ! request()->routeIs($name)])>{{ $label }}</a>
        @endif
    @endforeach
</div>
