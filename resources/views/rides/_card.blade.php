{{-- One ride as a list row. Expects $ride; optional $pickupKm. --}}
<a href="{{ route('rides.show', [$ride, ...($pinQuery ?? [])]) }}" class="card flex items-center gap-4 p-4 transition hover:border-brand-300 hover:shadow-sm">
    <div class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-slate-50 text-center">
        <span class="text-base font-bold leading-none text-slate-900">{{ $ride->departure_at->format('H:i') }}</span>
        <span class="text-[11px] text-slate-500">{{ $ride->departure_at->format('D j') }}</span>
    </div>
    <div class="min-w-0 flex-1">
        <p class="truncate font-semibold text-slate-900">
            {{ $ride->direction->value === 'to_campus' ? $ride->area_label.' → Campus' : 'Campus → '.$ride->area_label }}
        </p>
        <p class="truncate text-sm text-slate-500">
            {{ $ride->driver->name }}
            @if ($rating = $ride->driver->averageRating()) · ★ {{ $rating }} @endif
            · {{ $ride->vehicle->type->value === 'motor' ? 'Motorbike' : 'Car' }}
            @isset($pickupKm) · {{ number_format($pickupKm, 1) }} km from you @endisset
        </p>
        <div class="mt-1.5 flex flex-wrap gap-1.5">
            @if ($ride->women_only)<span class="badge bg-pink-50 text-pink-700 ring-1 ring-inset ring-pink-200">Women only</span>@endif
            @isset($showStatus)<x-status :status="$ride->status" />@endisset
            @if (($ride->pending_count ?? 0) > 0)<span class="badge bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200">{{ $ride->pending_count }} request(s)</span>@endif
        </div>
    </div>
    <div class="text-right">
        <p class="font-semibold text-slate-900">{{ $ride->fuel_per_seat ? rupiah($ride->fuel_per_seat) : 'Free' }}</p>
        <p class="text-xs text-slate-500">per seat</p>
    </div>
</a>
