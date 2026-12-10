<x-guest-layout>
    <h1 class="page-title">Welcome back</h1>
    <p class="mt-1 text-sm text-slate-500">Log in with your campus email.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" value="Campus email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request'))
                    <a class="mb-1.5 text-sm font-medium text-brand-700 hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-700 focus:ring-brand-500"> Remember me
        </label>
        <x-primary-button class="w-full">Log in</x-primary-button>
        <p class="text-center text-sm text-slate-500">New here? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Create an account</a></p>
    </form>
</x-guest-layout>
