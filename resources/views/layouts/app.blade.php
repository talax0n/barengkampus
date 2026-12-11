<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth<meta name="live-version" content="{{ \App\Support\LiveVersion::current() }}" data-url="{{ route('live') }}">@endauth
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="min-h-screen">
        @auth @include('layouts.navigation') @else @include('layouts.public-nav') @endauth

        @isset($header)
            <header class="border-b border-slate-200 bg-white">
                <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">{{ $header }}</div>
            </header>
        @endisset

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
