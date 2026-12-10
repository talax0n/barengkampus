<x-app-layout>
    <x-slot name="title">Recurring rides</x-slot>
    <x-page-header title="Recurring rides" subtitle="Set your weekly commute once. We post the rides 7 days ahead, every night." />

    @if ($schedules->isNotEmpty())
        <div class="mb-8 space-y-3">
            @foreach ($schedules as $s)
                <div class="card flex flex-wrap items-center justify-between gap-4 p-5">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $s->direction->value === 'to_campus' ? $s->area_label.' → Campus' : 'Campus → '.$s->area_label }}</p>
                        <p class="text-sm text-slate-500">
                            {{ collect($s->days)->sort()->map(fn ($d) => ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][$d])->implode(', ') }}
                            at {{ substr($s->time, 0, 5) }} · {{ $s->starts_on->format('j M') }} – {{ $s->ends_on->format('j M Y') }} · {{ $s->vehicle->label() }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span @class(['badge ring-1 ring-inset', 'bg-brand-50 text-brand-800 ring-brand-200' => $s->active, 'bg-slate-100 text-slate-600 ring-slate-200' => ! $s->active])>{{ $s->active ? 'Active' : 'Paused' }}</span>
                        <form method="POST" action="{{ route('schedules.toggle', $s) }}">@csrf<button class="btn-secondary py-1.5">{{ $s->active ? 'Pause' : 'Resume' }}</button></form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <h2 class="mb-4 text-lg font-semibold text-slate-900">New schedule</h2>
    @if ($vehicles->isEmpty())
        <div class="card p-6 text-sm text-slate-600">You need an approved vehicle first. <a class="font-semibold text-brand-700 hover:underline" href="{{ route('vehicles.index') }}">Manage vehicles</a></div>
    @else
        @include('rides._form', ['action' => route('schedules.store'), 'whenPartial' => 'rides._when_recurring', 'submitLabel' => 'Save schedule'])
    @endif
</x-app-layout>
