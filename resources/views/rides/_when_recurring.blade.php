<fieldset>
    <legend class="label">Repeat on</legend>
    <div class="grid grid-cols-7 gap-1">
        @foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $n => $d)
            <label class="cursor-pointer rounded-lg border border-slate-300 py-2 text-center text-xs font-semibold text-slate-600 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-700 has-[:checked]:text-white">
                <input type="checkbox" name="days[]" value="{{ $n }}" class="sr-only" @checked(in_array($n, old('days', [])))>{{ $d }}
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('days')" />
    <x-input-error :messages="$errors->get('days.*')" />
</fieldset>
<div class="grid grid-cols-3 gap-3">
    <div>
        <x-input-label for="time" value="Time" />
        <x-text-input id="time" name="time" type="time" :value="old('time', '07:00')" required />
        <x-input-error :messages="$errors->get('time')" />
    </div>
    <div>
        <x-input-label for="starts_on" value="From" />
        <x-text-input id="starts_on" name="starts_on" type="date" :value="old('starts_on', today()->toDateString())" required />
    </div>
    <div>
        <x-input-label for="ends_on" value="Until" />
        <x-text-input id="ends_on" name="ends_on" type="date" :value="old('ends_on', today()->addMonths(3)->toDateString())" required />
    </div>
    <x-input-error class="col-span-3" :messages="$errors->get('ends_on')" />
</div>
