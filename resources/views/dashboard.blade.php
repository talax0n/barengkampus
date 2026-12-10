<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>
    <x-page-header :title="'Hi, '.Str::before(auth()->user()->name, ' ')" subtitle="Your rides and the impact you've made.">
        <x-slot name="actions">
            <a href="{{ route('rides.search') }}" class="btn-primary">Find a ride</a>
            @if (auth()->user()->isApprovedDriver())<a href="{{ route('rides.create') }}" class="btn-secondary">Offer a ride</a>@endif
        </x-slot>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Trips as passenger" :value="$mine['trips']" />
        <x-stat label="CO₂ you saved" :value="number_format($mine['co2_kg'], 1).' kg'" />
        <x-stat label="Money you saved" :value="rupiah($mine['money_rp'])" />
        <x-stat label="Your rating" :value="$rating ? '★ '.$rating : '—'" />
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section>
            <h2 class="mb-3 font-semibold text-slate-900">Upcoming as passenger</h2>
            <div class="space-y-3">
                @forelse ($upcomingAsPassenger as $ride)
                    @include('rides._card')
                @empty
                    <div class="card p-6 text-sm text-slate-500">No confirmed seats. <a href="{{ route('rides.search') }}" class="font-semibold text-brand-700 hover:underline">Find a ride</a></div>
                @endforelse
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold text-slate-900">Upcoming as driver</h2>
            <div class="space-y-3">
                @if (! auth()->user()->isApprovedDriver())
                    <div class="card p-6 text-sm text-slate-500">Have a motorbike or car? <a href="{{ route('driver.apply') }}" class="font-semibold text-brand-700 hover:underline">Become a driver</a> and share your empty seat.</div>
                @else
                    @forelse ($upcomingAsDriver as $ride)
                        @include('rides._card', ['showStatus' => true])
                    @empty
                        <div class="card p-6 text-sm text-slate-500">No rides posted. <a href="{{ route('rides.create') }}" class="font-semibold text-brand-700 hover:underline">Offer one</a></div>
                    @endforelse
                @endif
            </div>
        </section>
    </div>
</x-app-layout>
