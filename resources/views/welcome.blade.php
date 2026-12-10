<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BarengKampus · Campus ride-sharing for {{ config('campus.name') }}</title>
    <meta name="description" content="Share rides to {{ config('campus.name') }}. Verified students, women-only rides, fuel cost split, real CO₂ savings.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
    @include('layouts.public-nav')

    <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
        <div>
            <span class="badge bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-200">For {{ config('campus.name') }} students</span>
            <h1 class="mt-5 text-4xl font-extrabold leading-[1.1] tracking-tight text-slate-900 sm:text-5xl">Going to campus?<br><span class="text-brand-700">Go together.</span></h1>
            <p class="mt-5 max-w-lg text-lg text-slate-600">BarengKampus matches students who commute the same way. Drivers share empty seats and split fuel. Passengers skip the ojol bill. Everyone cuts traffic and CO₂.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">Join with campus email</a>
                <a href="{{ route('impact') }}" class="btn-secondary px-6 py-3 text-base">See our impact</a>
            </div>
            <p class="mt-4 text-sm text-slate-500">Only &#64;{{ config('campus.email_domain') }} accounts. Drivers are checked by campus admins.</p>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <x-stat label="Shared trips" :value="number_format($totals['trips'])" />
            <x-stat label="CO₂ saved" :value="number_format($totals['co2_kg'], 1).' kg'" />
            <x-stat label="Km shared" :value="number_format($totals['km'], 0)" />
            <x-stat label="Saved by students" :value="rupiah($totals['money_rp'])" />
        </div>
    </section>

    <section class="border-y border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">How it works</h2>
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['1', 'Drop your pin', 'Mark where you live. We show rides starting within 2 km and leaving within 30 minutes of your time.'],
                    ['2', 'Request a seat', 'The driver accepts, then you can chat on WhatsApp. Women can choose women-only rides.'],
                    ['3', 'Ride and rate', 'Split the fuel cost, rate each other, and watch your CO₂ savings grow on your dashboard.'],
                ] as [$n, $title, $text])
                    <div class="card p-6">
                        <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ $n }}</span>
                        <h3 class="mt-4 font-semibold text-slate-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm text-slate-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6">
        <h2 class="text-2xl font-bold tracking-tight text-slate-900">Built for the SDGs</h2>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['SDG 11', 'Sustainable cities', 'Fewer cars at the campus gate and in the parking lot.'],
                ['SDG 13', 'Climate action', 'Every shared trip avoids a solo ride and its emissions.'],
                ['SDG 5', 'Gender equality', 'Women-only rides for safer travel.'],
                ['SDG 3', 'Good health', 'Verified drivers, ratings and reports for road safety.'],
            ] as [$code, $title, $text])
                <div class="rounded-2xl border border-slate-200 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-700">{{ $code }}</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $title }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <footer class="border-t border-slate-200">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-8 text-sm text-slate-500 sm:px-6">
            <x-application-logo />
            <p>A student project for {{ config('campus.name') }}. Drivers split fuel only and never charge fares.</p>
        </div>
    </footer>
</body>
</html>
