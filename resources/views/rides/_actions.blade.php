@php
    $status = $ride->status->value;
    $driverContact = $myRequest && $myRequest->status->value === 'accepted';
@endphp

@if ($isDriver)
    <div class="card space-y-3 p-5">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Manage ride</p>
        @if (in_array($status, ['open', 'full']))
            <form method="POST" action="{{ route('rides.start', $ride) }}">@csrf
                <button class="btn-primary w-full">Start ride</button>
            </form>
            <p class="text-xs text-slate-500">Available from {{ $ride->departure_at->copy()->subMinutes(config('rideshare.start_window_minutes'))->format('H:i') }}. Pending requests are declined when you start.</p>
            <form method="POST" action="{{ route('rides.cancel', $ride) }}" onsubmit="return confirm('Cancel this ride? Passengers will be told.')">@csrf
                <button class="btn-danger w-full">Cancel ride</button>
            </form>
        @elseif ($status === 'in_progress')
            <form method="POST" action="{{ route('rides.complete', $ride) }}">@csrf
                <button class="btn-primary w-full">Complete ride</button>
            </form>
        @else
            <p class="text-sm text-slate-600">This ride is {{ str_replace('_', ' ', $status) }}.</p>
        @endif
    </div>
@else
    <div class="card space-y-4 p-5">
        @if ($myRequest && in_array($myRequest->status->value, ['pending', 'accepted']))
            <div class="flex items-center justify-between">
                <p class="font-semibold text-slate-900">Your request</p>
                <x-status :status="$myRequest->status" />
            </div>
            @if ($driverContact)
                <a href="{{ $ride->driver->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-primary w-full">Chat driver on WhatsApp</a>
                <p class="text-xs text-slate-500">Pickup at your pin, {{ number_format($myRequest->distance_km, 1) }} km from campus. Pay the fuel share directly to the driver.</p>
            @else
                <p class="text-sm text-slate-600">Waiting for the driver to answer. You'll get a notification.</p>
            @endif
            @if (in_array($status, ['open', 'full']))
                <form method="POST" action="{{ route('requests.cancel', $myRequest) }}">@csrf
                    <button class="btn-secondary w-full">Cancel my request</button>
                </form>
            @endif
        @elseif ($status === 'open' && $ride->departure_at->isFuture())
            <form method="POST" action="{{ route('requests.store', $ride) }}" class="space-y-4">
                @csrf
                <p class="font-semibold text-slate-900">Request a seat</p>
                <div>
                    <p class="label">Your pickup pin</p>
                    <input type="hidden" id="pickup_lat" name="lat" value="{{ old('lat', $pickupLat) }}">
                    <input type="hidden" id="pickup_lng" name="lng" value="{{ old('lng', $pickupLng) }}">
                    <x-pin-map editable lat-input="pickup_lat" lng-input="pickup_lng" :fit="false" height="h-56"
                        :markers="[['lat' => $ride->lat, 'lng' => $ride->lng, 'label' => 'Ride starts here']]" />
                    <p class="mt-1 text-xs text-slate-500">Must be within {{ config('rideshare.match_radius_km') }} km of the ride's pin.</p>
                    <x-input-error :messages="$errors->get('lat')" />
                </div>
                <div>
                    <x-input-label for="note" value="Note to driver (optional)" />
                    <textarea id="note" name="note" rows="2" class="input" placeholder="e.g. I'm at the Indomaret on the corner">{{ old('note') }}</textarea>
                </div>
                <x-primary-button class="w-full">Request seat · {{ $ride->fuel_per_seat ? rupiah($ride->fuel_per_seat) : 'Free' }}</x-primary-button>
            </form>
        @else
            <p class="text-sm text-slate-600">This ride is not taking requests.</p>
        @endif
        @if (Route::has('reports.create'))
            <a href="{{ route('reports.create', ['user' => $ride->driver_id, 'ride' => $ride->id]) }}" class="block text-center text-xs font-medium text-slate-400 hover:text-red-600">Report this driver</a>
        @endif
    </div>
@endif
