<x-app-layout>
    <x-slot name="title">Offer a ride</x-slot>
    <x-page-header title="Offer a ride" subtitle="Drop a pin where you start (or end) your trip. Campus is always the other end." />

    @if ($vehicles->isEmpty())
        <div class="card p-6 text-sm text-slate-600">You have no approved vehicle yet. <a class="font-semibold text-brand-700 hover:underline" href="{{ route('vehicles.index') }}">Manage vehicles</a></div>
    @else
    @php
        $vehicleData = $vehicles->mapWithKeys(fn ($v) => [$v->id => ['type' => $v->type->value, 'max' => $v->maxPassengerSeats()]]);
    @endphp
    <form method="POST" action="{{ route('rides.store') }}"
          x-data="offerForm(@js($vehicleData), @js($rates), @js(config('campus.lat')), @js(config('campus.lng')))"
          class="grid gap-6 lg:grid-cols-[24rem_1fr]">
        @csrf
        <div class="card order-2 space-y-5 p-6 lg:order-1">
            <fieldset>
                <legend class="label">Direction</legend>
                <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                    @foreach (['to_campus' => 'To campus', 'from_campus' => 'Going home'] as $value => $label)
                        <label class="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-medium text-slate-600 has-[:checked]:bg-white has-[:checked]:text-slate-900 has-[:checked]:shadow-sm">
                            <input type="radio" name="direction" value="{{ $value }}" class="sr-only" @checked(old('direction', 'to_campus') === $value)> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <x-input-label for="area_label" value="Area name" />
                <x-text-input id="area_label" name="area_label" :value="old('area_label')" required placeholder="e.g. Gading Serpong" />
                <p class="mt-1 text-xs text-slate-500" x-text="km ? km.toFixed(1) + ' km from campus' : 'Click the map to drop your pin'"></p>
                <x-input-error :messages="$errors->get('lat')" />
                <x-input-error :messages="$errors->get('area_label')" />
            </div>

            <div>
                <x-input-label for="departure_at" value="Departure time" />
                <x-text-input id="departure_at" name="departure_at" type="datetime-local" :value="old('departure_at')" required />
                <x-input-error :messages="$errors->get('departure_at')" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2">
                    <x-input-label for="vehicle_id" value="Vehicle" />
                    <select id="vehicle_id" name="vehicle_id" x-model="vehicleId" class="input">
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}" @selected(old('vehicle_id') == $v->id)>{{ $v->label() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('vehicle_id')" />
                </div>
                <div>
                    <x-input-label for="seats_offered" value="Seats" />
                    <x-text-input id="seats_offered" name="seats_offered" type="number" min="1" x-bind:max="vehicles[vehicleId].max" x-bind:readonly="vehicles[vehicleId].max === 1" :value="old('seats_offered', 1)" required />
                    <x-input-error :messages="$errors->get('seats_offered')" />
                </div>
                <div>
                    <x-input-label for="fuel_per_seat" value="Fuel / seat (Rp)" />
                    <x-text-input id="fuel_per_seat" name="fuel_per_seat" type="number" min="0" step="500" x-bind:max="cap" :value="old('fuel_per_seat', 0)" required />
                </div>
                <p class="col-span-2 -mt-2 text-xs text-slate-500">Max <span class="font-semibold text-slate-700" x-text="'Rp ' + cap.toLocaleString('id-ID')"></span> per seat. You only split fuel, never charge a fare.</p>
                <x-input-error class="col-span-2" :messages="$errors->get('fuel_per_seat')" />
            </div>

            @if (auth()->user()->isFemale())
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm">
                    <input type="hidden" name="women_only" value="0">
                    <input type="checkbox" name="women_only" value="1" class="mt-0.5 rounded border-slate-300 text-brand-700 focus:ring-brand-500" @checked(old('women_only'))>
                    <span><span class="font-medium text-slate-800">Women-only ride</span><br><span class="text-slate-500">Only female students can see and request it.</span></span>
                </label>
            @endif

            <div>
                <x-input-label for="note" value="Note (optional)" />
                <textarea id="note" name="note" rows="2" class="input" placeholder="Meeting point details, helmet available, etc.">{{ old('note') }}</textarea>
            </div>

            <x-primary-button class="w-full">Post ride</x-primary-button>
        </div>

        <div class="order-1 lg:order-2">
            <input type="hidden" id="lat" name="lat" value="{{ old('lat') }}">
            <input type="hidden" id="lng" name="lng" value="{{ old('lng') }}">
            <x-pin-map editable lat-input="lat" lng-input="lng" height="h-80 lg:h-[calc(100vh-14rem)] lg:min-h-[32rem]" class="lg:sticky lg:top-24" />
        </div>
    </form>
    @endif

    <script>
        function offerForm(vehicles, rates, campusLat, campusLng) {
            const toRad = (d) => d * Math.PI / 180;
            const haversine = (lat, lng) => {
                const a = Math.sin(toRad(campusLat - lat) / 2) ** 2 + Math.cos(toRad(lat)) * Math.cos(toRad(campusLat)) * Math.sin(toRad(campusLng - lng) / 2) ** 2;
                return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            };
            return {
                vehicles,
                vehicleId: String(document.getElementById('vehicle_id')?.value ?? Object.keys(vehicles)[0]),
                km: 0,
                get cap() { return Math.round(this.km * rates[this.vehicles[this.vehicleId].type]); },
                init() {
                    const lat = parseFloat(document.getElementById('lat').value);
                    if (lat) this.km = haversine(lat, parseFloat(document.getElementById('lng').value));
                    window.addEventListener('pin-changed', (e) => { this.km = haversine(e.detail.lat, e.detail.lng); });
                },
            };
        }
    </script>
</x-app-layout>
