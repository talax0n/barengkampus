<x-app-layout>
    <x-slot name="title">My rides</x-slot>
    <x-page-header title="My rides" subtitle="Rides you offer as a driver.">
        <x-slot name="actions">
            @if (Route::has('schedules.index'))<a href="{{ route('schedules.index') }}" class="btn-secondary">Recurring</a>@endif
            <a href="{{ route('rides.create') }}" class="btn-primary">Offer a ride</a>
        </x-slot>
    </x-page-header>
    <div class="space-y-3">
        @forelse ($rides as $ride)
            @include('rides._card', ['showStatus' => true])
        @empty
            <div class="card p-10 text-center">
                <p class="font-semibold text-slate-900">No rides yet</p>
                <p class="mt-1 text-sm text-slate-500">Post your next commute and fill your empty seat.</p>
                <a href="{{ route('rides.create') }}" class="btn-primary mt-4">Offer a ride</a>
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $rides->links() }}</div>
</x-app-layout>
