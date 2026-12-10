<x-app-layout>
    <x-slot name="title">Impact</x-slot>
    <x-page-header title="Our impact" subtitle="Every completed shared trip, counted. CO₂ is the solo trip each passenger avoided." />
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Shared trips" :value="number_format($totals['trips'])" />
        <x-stat label="CO₂ saved" :value="number_format($totals['co2_kg'], 1).' kg'" hint="0.10 kg/km motorbike · 0.20 kg/km car" />
        <x-stat label="Km shared" :value="number_format($totals['km'], 1)" />
        <x-stat label="Money saved vs ojol" :value="rupiah($totals['money_rp'])" hint="Estimated ojol fare minus fuel share" />
    </div>
    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="card p-6">
            <h2 class="font-semibold text-slate-900">CO₂ saved per week (kg)</h2>
            <div class="mt-4 h-72"><canvas data-co2-chart='@json($weekly)'></canvas></div>
        </div>
        <div class="card p-6">
            <h2 class="font-semibold text-slate-900">Faculty leaderboard</h2>
            <ol class="mt-4 space-y-3">
                @forelse ($leaderboard as $i => $row)
                    <li class="flex items-center gap-3">
                        <span @class(['grid h-7 w-7 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-brand-700 text-white' => $i === 0, 'bg-slate-100 text-slate-600' => $i > 0])>{{ $i + 1 }}</span>
                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-slate-800">{{ $row->name }}</span>
                        <span class="text-sm font-semibold text-brand-700">{{ number_format($row->co2_kg, 1) }} kg</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No trips yet.</li>
                @endforelse
            </ol>
        </div>
    </div>
</x-app-layout>
