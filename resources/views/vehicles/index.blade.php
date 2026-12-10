<x-app-layout>
    <x-slot name="title">Vehicles</x-slot>
    <x-page-header title="Vehicles" subtitle="Each vehicle needs an approved STNK before you can use it for rides." />
    <div class="grid gap-8 lg:grid-cols-[1fr_24rem]">
        <div class="space-y-3">
            @forelse ($vehicles as $vehicle)
                <div class="card flex items-center justify-between p-5">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $vehicle->model }} <span class="font-normal text-slate-500">· {{ $vehicle->color }}</span></p>
                        <p class="text-sm text-slate-500">{{ $vehicle->plate }} · {{ $vehicle->type->value === 'motor' ? 'Motorbike' : 'Car, '.$vehicle->seats.' seats' }}</p>
                        @if ($vehicle->admin_note)<p class="mt-1 text-xs text-red-600">{{ $vehicle->admin_note }}</p>@endif
                    </div>
                    <x-status :status="$vehicle->status" />
                </div>
            @empty
                <p class="text-sm text-slate-500">No vehicles yet.</p>
            @endforelse
        </div>
        <form method="POST" action="{{ route('vehicles.store') }}" enctype="multipart/form-data" class="card h-fit space-y-5 p-6">
            @csrf
            <h2 class="font-semibold text-slate-900">Add a vehicle</h2>
            @include('vehicles._fields')
            <x-primary-button class="w-full">Add vehicle</x-primary-button>
        </form>
    </div>
</x-app-layout>
