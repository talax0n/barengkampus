<x-app-layout>
    <x-slot name="title">Ride</x-slot>
    @php
        $route = $ride->direction->value === 'to_campus' ? $ride->area_label.' → Campus' : 'Campus → '.$ride->area_label;
        $seatsLeft = $ride->seats_offered - $ride->requests->where('status.value', 'accepted')->count();
    @endphp
    <a href="{{ url()->previous() }}" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-slate-800">← Back</a>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <div class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">{{ $ride->departure_at->format('l, j F Y · H:i') }}</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $route }}</h1>
                    </div>
                    <div class="flex gap-2">
                        @if ($ride->women_only)<span class="badge bg-pink-50 text-pink-700 ring-1 ring-inset ring-pink-200">Women only</span>@endif
                        <x-status :status="$ride->status" />
                    </div>
                </div>
                <dl class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div><dt class="text-xs text-slate-500">Distance</dt><dd class="font-semibold">{{ number_format($ride->distance_km, 1) }} km</dd></div>
                    <div><dt class="text-xs text-slate-500">Seats left</dt><dd class="font-semibold">{{ max(0, $seatsLeft) }} / {{ $ride->seats_offered }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Fuel / seat</dt><dd class="font-semibold">{{ $ride->fuel_per_seat ? rupiah($ride->fuel_per_seat) : 'Free' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">CO₂ saved / rider</dt><dd class="font-semibold text-brand-700">~{{ $co2PerPassenger }} kg</dd></div>
                </dl>
                @if ($ride->note)<p class="mt-5 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">{{ $ride->note }}</p>@endif
            </div>

            <x-pin-map :lat="$ride->lat" :lng="$ride->lng" height="h-72"
                :markers="$isDriver ? $ride->requests->whereIn('status.value', ['pending', 'accepted'])->map(fn ($r) => ['lat' => $r->lat, 'lng' => $r->lng, 'label' => $r->passenger->name.' ('.$r->status->value.')'])->values()->all() : []" />

            @includeIf('rides._requests')
        </div>

        <aside class="space-y-6">
            <div class="card p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Driver</p>
                <div class="mt-3 flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-full bg-brand-50 font-bold text-brand-800">{{ Str::substr($ride->driver->name, 0, 1) }}</span>
                    <div>
                        <p class="font-semibold text-slate-900">{{ $ride->driver->name }}</p>
                        <p class="text-sm text-slate-500">{{ $ride->driver->faculty?->name }}</p>
                    </div>
                </div>
                <dl class="mt-4 space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Rating</dt><dd class="font-medium">{{ $ride->driver->averageRating() ? '★ '.$ride->driver->averageRating() : 'New driver' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Vehicle</dt><dd class="font-medium">{{ $ride->vehicle->model }}, {{ $ride->vehicle->color }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Plate</dt><dd class="font-medium">{{ $ride->vehicle->plate }}</dd></div>
                </dl>
            </div>
            @includeIf('rides._actions')
        </aside>
    </div>
</x-app-layout>
