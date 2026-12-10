<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <x-input-label for="phone" value="WhatsApp number" />
            <x-text-input id="phone" name="phone" type="text" :value="old('phone', $user->phone)" required />
            <x-input-error :messages="$errors->get('phone')" />
        </div>

        <div>
            <x-input-label value="Home pin" />
            <p class="mb-2 text-xs text-slate-500">Optional. Used as your default pin when searching. Only you can see it.</p>
            <input type="hidden" id="home_lat" name="home_lat" value="{{ old('home_lat', $user->home_lat) }}">
            <input type="hidden" id="home_lng" name="home_lng" value="{{ old('home_lng', $user->home_lng) }}">
            <x-pin-map editable lat-input="home_lat" lng-input="home_lng" height="h-56" />
            <x-input-error :messages="$errors->get('home_lat')" />
        </div>

        <dl class="grid grid-cols-3 gap-4 rounded-xl bg-slate-50 p-4 text-sm">
            <div><dt class="text-slate-500">NIM</dt><dd class="font-medium">{{ $user->nim }}</dd></div>
            <div><dt class="text-slate-500">Gender</dt><dd class="font-medium">{{ $user->gender->label() }}</dd></div>
            <div><dt class="text-slate-500">Faculty</dt><dd class="font-medium">{{ $user->faculty?->name }}</dd></div>
        </dl>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
