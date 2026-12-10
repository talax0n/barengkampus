<div x-data="{ type: '{{ old('type', 'motor') }}' }" class="space-y-5">
    <fieldset>
        <legend class="label">Vehicle type</legend>
        <div class="grid grid-cols-2 gap-3">
            @foreach (['motor' => 'Motorbike', 'car' => 'Car'] as $value => $label)
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 px-4 py-2.5 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                    <input type="radio" name="type" value="{{ $value }}" x-model="type" class="text-brand-700 focus:ring-brand-500"> {{ $label }}
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('type')" />
    </fieldset>
    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <x-input-label for="plate" value="Plate number" />
            <x-text-input id="plate" name="plate" :value="old('plate')" required placeholder="B 1234 XYZ" />
            <x-input-error :messages="$errors->get('plate')" />
        </div>
        <div>
            <x-input-label for="model" value="Brand & model" />
            <x-text-input id="model" name="model" :value="old('model')" required placeholder="Honda Vario" />
            <x-input-error :messages="$errors->get('model')" />
        </div>
        <div>
            <x-input-label for="color" value="Color" />
            <x-text-input id="color" name="color" :value="old('color')" required />
            <x-input-error :messages="$errors->get('color')" />
        </div>
    </div>
    <div x-show="type === 'car'" x-cloak>
        <x-input-label for="seats" value="Seats (including driver)" />
        <x-text-input id="seats" name="seats" type="number" min="2" max="8" :value="old('seats', 5)" class="sm:max-w-[8rem]" />
        <x-input-error :messages="$errors->get('seats')" />
    </div>
    <div>
        <x-input-label for="stnk" value="STNK photo (vehicle registration)" />
        <input id="stnk" name="stnk" type="file" accept="image/*,application/pdf" required class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
        <x-input-error :messages="$errors->get('stnk')" />
    </div>
</div>
