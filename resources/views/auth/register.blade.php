<x-guest-layout>
    <h1 class="page-title">Create your account</h1>
    <p class="mt-1 text-sm text-slate-500">Only students with a <span class="font-medium text-slate-700">&#64;{{ config('campus.email_domain') }}</span> email can join.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="name" value="Full name" />
            <x-text-input id="name" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>
        <div>
            <x-input-label for="email" value="Campus email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="firstname.lastname@{{ config('campus.email_domain') }}" />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="nim" value="NIM" />
                <x-text-input id="nim" name="nim" inputmode="numeric" :value="old('nim')" required />
                <x-input-error :messages="$errors->get('nim')" />
            </div>
            <div>
                <x-input-label for="phone" value="WhatsApp number" />
                <x-text-input id="phone" name="phone" inputmode="tel" :value="old('phone')" required placeholder="08xxxxxxxxxx" />
                <x-input-error :messages="$errors->get('phone')" />
            </div>
        </div>
        <div>
            <x-input-label for="faculty_id" value="Faculty / School" />
            <select id="faculty_id" name="faculty_id" class="input" required>
                <option value="">Choose…</option>
                @foreach ($faculties as $faculty)
                    <option value="{{ $faculty->id }}" @selected(old('faculty_id') == $faculty->id)>{{ $faculty->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('faculty_id')" />
        </div>
        <fieldset>
            <legend class="label">Gender</legend>
            <div class="grid grid-cols-2 gap-3">
                @foreach (['female' => 'Female', 'male' => 'Male'] as $value => $label)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-300 px-4 py-2.5 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" name="gender" value="{{ $value }}" class="text-brand-700 focus:ring-brand-500" @checked(old('gender') === $value) required>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <p class="mt-1.5 text-xs text-slate-500">Used for women-only rides. Only an admin can change it later.</p>
            <x-input-error :messages="$errors->get('gender')" />
        </fieldset>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="password" value="Password" />
                <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" />
            </div>
            <div>
                <x-input-label for="password_confirmation" value="Confirm password" />
                <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            </div>
        </div>
        <x-primary-button class="w-full">Create account</x-primary-button>
        <p class="text-center text-sm text-slate-500">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Log in</a></p>
    </form>
</x-guest-layout>
