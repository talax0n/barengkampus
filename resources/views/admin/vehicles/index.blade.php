<x-app-layout>
    <x-slot name="title">Vehicles</x-slot>
    <x-page-header title="Admin" />
    @include('admin._tabs')
    <div class="card divide-y divide-slate-100">
        @forelse ($vehicles as $vehicle)
            <div class="flex flex-wrap items-center justify-between gap-4 p-5">
                <div>
                    <p class="font-semibold text-slate-900">{{ $vehicle->plate }} <x-status :status="$vehicle->status" class="ml-2" /></p>
                    <p class="text-sm text-slate-500">{{ $vehicle->model }} · {{ $vehicle->color }} · {{ $vehicle->type->value === 'motor' ? 'Motorbike' : 'Car, '.$vehicle->seats.' seats' }} · Owner {{ $vehicle->user->name }}</p>
                    <a class="text-sm font-medium text-brand-700 hover:underline" target="_blank" href="{{ route('documents.show', ['stnk', $vehicle->id]) }}">View STNK</a>
                </div>
                @if ($vehicle->status->value === 'pending')
                    @include('admin._decide', ['action' => route('admin.vehicles.decide', $vehicle)])
                @endif
            </div>
        @empty
            <p class="p-5 text-sm text-slate-500">No vehicles.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $vehicles->links() }}</div>
</x-app-layout>
