<div>
    <x-input-label for="departure_at" value="Departure time" />
    <x-text-input id="departure_at" name="departure_at" type="datetime-local" :value="old('departure_at')" required />
    <x-input-error :messages="$errors->get('departure_at')" />
</div>
