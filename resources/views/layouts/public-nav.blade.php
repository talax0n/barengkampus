<nav class="sticky top-0 z-[1000] border-b border-slate-200 bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
        <a href="{{ route('home') }}"><x-application-logo /></a>
        <div class="flex items-center gap-2">
            <a href="{{ route('impact') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 sm:block">Impact</a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary">Open app</a>
            @else
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Log in</a>
                <a href="{{ route('register') }}" class="btn-primary">Sign up</a>
            @endauth
        </div>
    </div>
</nav>
