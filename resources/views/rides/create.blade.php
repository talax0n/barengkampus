<x-app-layout>
    <x-slot name="title">Offer a ride</x-slot>
    <x-page-header title="Offer a ride" subtitle="Drop a pin where you start (or end) your trip. Campus is always the other end." />

    @if ($vehicles->isEmpty())
        <div class="card p-6 text-sm text-slate-600">You have no approved vehicle yet. <a class="font-semibold text-brand-700 hover:underline" href="{{ route('vehicles.index') }}">Manage vehicles</a></div>
    @else
    @include('rides._form', ['action' => route('rides.store'), 'whenPartial' => 'rides._when_once', 'submitLabel' => 'Post ride'])
    @endif
</x-app-layout>
