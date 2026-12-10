<x-app-layout>
    <x-slot name="title">Find a ride</x-slot>
    <div class="grid gap-6 lg:grid-cols-[24rem_1fr]">
        <div class="space-y-4">
            <form method="GET" action="{{ route('rides.search') }}" class="card space-y-4 p-5">
                <h1 class="text-lg font-bold text-slate-900">Find a ride</h1>
                <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                    @foreach (['to_campus' => 'To campus', 'from_campus' => 'Going home'] as $value => $label)
                        <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-medium text-slate-600 has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm">
                            <input type="radio" name="direction" value="{{ $value }}" class="sr-only" @checked($direction->value === $value)> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <div>
                    <x-input-label for="at" value="Around" />
                    <x-text-input id="at" type="datetime-local" name="at" :value="$at->format('Y-m-d\TH:i')" />
                    <p class="mt-1 text-xs text-slate-500">We match rides within ±{{ config('rideshare.time_window_minutes') }} min and {{ config('rideshare.match_radius_km') }} km of your pin.</p>
                </div>
                <input type="hidden" id="search_lat" name="lat" value="{{ $lat }}">
                <input type="hidden" id="search_lng" name="lng" value="{{ $lng }}">
                <x-input-error :messages="$errors->get('lat')" />
                <x-primary-button class="w-full">Search rides</x-primary-button>
            </form>

            @if ($lat === null)
                <div class="card p-6 text-center text-sm text-slate-500">
                    <p class="font-semibold text-slate-900">Drop a pin on the map</p>
                    <p class="mt-1">Tap where you live (or use your location), then search.</p>
                </div>
            @else
                <p class="px-1 text-sm font-medium text-slate-500">{{ $rides->count() }} {{ Str::plural('ride', $rides->count()) }} found</p>
                <div class="space-y-3">
                    @forelse ($rides as $ride)
                        @include('rides._card', ['pickupKm' => $ride->pickup_km, 'pinQuery' => ['lat' => $lat, 'lng' => $lng]])
                    @empty
                        <div class="card p-6 text-center text-sm text-slate-500">
                            <p class="font-semibold text-slate-900">No rides match yet</p>
                            <p class="mt-1">Try another time, or move your pin closer to a main road.</p>
                        </div>
                    @endforelse
                </div>
            @endif
        </div>

        <div>
            <x-pin-map editable lat-input="search_lat" lng-input="search_lng" :circle-km="config('rideshare.match_radius_km')"
                :markers="$rides->map(fn ($r) => ['lat' => $r->lat, 'lng' => $r->lng, 'label' => $r->departure_at->format('H:i').' · '.$r->driver->name, 'url' => route('rides.show', [$r, 'lat' => $lat, 'lng' => $lng])])->values()->all()"
                height="h-80 lg:h-[calc(100vh-8rem)] lg:min-h-[32rem]" class="lg:sticky lg:top-24" />
        </div>
    </div>
</x-app-layout>
