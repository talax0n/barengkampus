<x-app-layout>
    <x-slot name="title">Driver applications</x-slot>
    <x-page-header title="Admin" />
    @include('admin._tabs')
    <div class="card divide-y divide-slate-100">
        @forelse ($profiles as $profile)
            <div class="flex flex-wrap items-center justify-between gap-4 p-5">
                <div>
                    <p class="font-semibold text-slate-900">{{ $profile->user->name }} <x-status :status="$profile->status" class="ml-2" /></p>
                    <p class="text-sm text-slate-500">{{ $profile->user->email }} · NIM {{ $profile->user->nim }} · {{ $profile->user->faculty?->name }}</p>
                    <p class="mt-1 text-sm">
                        <a class="font-medium text-brand-700 hover:underline" target="_blank" href="{{ route('documents.show', ['sim', $profile->id]) }}">SIM</a> ·
                        <a class="font-medium text-brand-700 hover:underline" target="_blank" href="{{ route('documents.show', ['ktm', $profile->id]) }}">KTM</a>
                        <span class="text-slate-400">· {{ $profile->user->vehicles->count() }} vehicle(s), see Vehicles tab</span>
                    </p>
                </div>
                @if ($profile->status->value === 'pending')
                    @include('admin._decide', ['action' => route('admin.drivers.decide', $profile)])
                @endif
            </div>
        @empty
            <p class="p-5 text-sm text-slate-500">No applications.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $profiles->links() }}</div>
</x-app-layout>
