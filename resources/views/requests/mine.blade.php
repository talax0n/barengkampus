<x-app-layout>
    <x-slot name="title">My requests</x-slot>
    <x-page-header title="My requests" subtitle="Seats you asked for as a passenger.">
        <x-slot name="actions"><a href="{{ route('rides.search') }}" class="btn-primary">Find a ride</a></x-slot>
    </x-page-header>
    <div class="space-y-3">
        @forelse ($requests as $req)
            <a href="{{ route('rides.show', $req->ride) }}" class="card flex items-center justify-between gap-4 p-4 hover:border-brand-300">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900">{{ $req->ride->routeLabel() }}</p>
                    <p class="text-sm text-slate-500">{{ $req->ride->departure_at->format('D j M · H:i') }} · {{ $req->ride->driver->name }}</p>
                </div>
                <x-status :status="$req->status" />
            </a>
        @empty
            <div class="card p-10 text-center">
                <p class="font-semibold text-slate-900">No requests yet</p>
                <p class="mt-1 text-sm text-slate-500">Find a ride near your home and request a seat.</p>
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
</x-app-layout>
