<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
    <div class="min-h-screen lg:grid lg:grid-cols-2">
        <aside class="relative hidden overflow-hidden bg-brand-700 lg:flex lg:flex-col lg:justify-between p-12 text-white">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-lg font-bold">BarengKampus</a>
            <div>
                <h2 class="text-4xl font-extrabold leading-tight tracking-tight">Ride together.<br>Save fuel.<br>Cut CO₂.</h2>
                <p class="mt-4 max-w-sm text-brand-100">Campus carpooling for {{ config('campus.name') }} students. Verified riders, women-only rides, real impact.</p>
            </div>
            <p class="text-sm text-brand-100">SDG 11 · SDG 13 · SDG 5 · SDG 3</p>
            <div class="pointer-events-none absolute -right-24 -bottom-24 h-96 w-96 rounded-full bg-brand-600/50"></div>
        </aside>
        <main class="flex items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <a href="{{ route('home') }}" class="mb-8 inline-block lg:hidden"><x-application-logo /></a>
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
