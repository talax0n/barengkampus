<x-app-layout>
    <x-slot name="title">Admin</x-slot>
    <x-page-header title="Admin" />
    @include('admin._tabs')
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('admin.drivers.index') }}"><x-stat label="Pending drivers" :value="$pendingDrivers" /></a>
        <a href="{{ route('admin.vehicles.index') }}"><x-stat label="Pending vehicles" :value="$pendingVehicles" /></a>
        <a href="{{ Route::has('admin.reports.index') ? route('admin.reports.index') : '#' }}"><x-stat label="Open reports" :value="$openReports" /></a>
        <x-stat label="Students" :value="$students" />
        <x-stat label="Upcoming rides" :value="$activeRides" />
        <x-stat label="CO₂ saved" :value="number_format($totals['co2_kg'], 1).' kg'" :hint="$totals['trips'].' trips'" />
    </div>
    <div class="card mt-6 p-6">
        <h2 class="font-semibold text-slate-900">CO₂ saved per week (kg)</h2>
        <div class="mt-4 h-64"><canvas data-co2-chart='@json($weekly)'></canvas></div>
    </div>
</x-app-layout>
