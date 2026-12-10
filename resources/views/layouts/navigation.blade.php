@php
    $user = Auth::user();
    $links = [['rides.search', 'Find a ride']];
    if ($user->isApprovedDriver()) {
        $links[] = ['rides.mine', 'My rides'];
    } elseif (Route::has('driver.apply')) {
        $links[] = ['driver.apply', 'Become a driver'];
    }
    $links[] = ['requests.mine', 'My requests'];
    $links[] = ['trips.mine', 'Trips'];
    $links[] = ['impact', 'Impact'];
    if ($user->isAdmin()) {
        $links[] = ['admin.index', 'Admin'];
    }
    $links = array_values(array_filter($links, fn ($l) => Route::has($l[0])));
    $unread = method_exists($user, 'unreadNotifications') ? $user->unreadNotifications()->count() : 0;
@endphp
<nav x-data="{ open: false }" class="sticky top-0 z-[1000] border-b border-slate-200 bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
        <div class="flex items-center gap-8">
            <a href="{{ route('dashboard') }}"><x-application-logo /></a>
            <div class="hidden items-center gap-1 md:flex">
                @foreach ($links as [$name, $label])
                    <a href="{{ route($name) }}" @class([
                        'rounded-lg px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800' => request()->routeIs($name.'*'),
                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs($name.'*'),
                    ])>{{ $label }}</a>
                @endforeach
            </div>
        </div>

        <div class="hidden items-center gap-3 md:flex">
            @if (Route::has('notifications.index'))
                <a href="{{ route('notifications.index') }}" class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Notifications">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if ($unread)<span class="absolute right-1 top-1 grid h-4 min-w-4 place-items-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ $unread }}</span>@endif
                </a>
            @endif
            <x-dropdown align="right" width="48">
                <x-slot name="trigger">
                    <button class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">{{ Str::of($user->name)->explode(' ')->map(fn ($w) => Str::substr($w, 0, 1))->take(2)->implode('') }}</span>
                        <span class="max-w-[10rem] truncate">{{ $user->name }}</span>
                    </button>
                </x-slot>
                <x-slot name="content">
                    <x-dropdown-link :href="route('profile.edit')">Profile</x-dropdown-link>
                    @if (Route::has('vehicles.index') && $user->driverProfile)
                        <x-dropdown-link :href="route('vehicles.index')">Vehicles</x-dropdown-link>
                    @endif
                    @if (Route::has('schedules.index') && $user->isApprovedDriver())
                        <x-dropdown-link :href="route('schedules.index')">Recurring rides</x-dropdown-link>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Log out</x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>

        <button @click="open = ! open" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 md:hidden" aria-label="Menu">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path :class="{'hidden': open}" stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/><path :class="{'hidden': ! open}" class="hidden" stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <div x-show="open" x-cloak class="border-t border-slate-200 bg-white md:hidden">
        <div class="space-y-1 px-4 py-3">
            @foreach ($links as [$name, $label])
                <a href="{{ route($name) }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ $label }}</a>
            @endforeach
            @if (Route::has('notifications.index'))
                <a href="{{ route('notifications.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Notifications @if($unread)({{ $unread }})@endif</a>
            @endif
            <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Profile</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-slate-700 hover:bg-slate-100">Log out</button></form>
        </div>
    </div>
</nav>
