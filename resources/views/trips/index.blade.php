<x-app-layout>
    <x-slot name="title">Trips</x-slot>
    <x-page-header title="Trips" subtitle="Completed shared rides. Rate each other to keep the community safe." />
    <div class="space-y-3">
        @forelse ($trips as $trip)
            @php
                $asDriver = $trip->ride->driver_id === $me;
                $other = $asDriver ? $trip->passenger : $trip->ride->driver;
                $myReview = $trip->reviews->firstWhere('reviewer_id', $me);
            @endphp
            <div class="card p-5" x-data="{ open: false, rating: 0 }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-900">{{ $trip->ride->routeLabel() }}</p>
                        <p class="text-sm text-slate-500">
                            {{ $trip->completed_at->format('D j M Y · H:i') }} ·
                            {{ $asDriver ? 'You drove '.$other->name : 'Ride with '.$other->name }}
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <p class="text-sm font-semibold text-brand-700">{{ number_format($trip->co2_saved_kg, 2) }} kg CO₂</p>
                            <p class="text-xs text-slate-500">{{ number_format($trip->distance_km, 1) }} km</p>
                        </div>
                        @if ($myReview)
                            <span class="text-sm font-medium text-slate-500">You rated ★ {{ $myReview->rating }}</span>
                        @else
                            <button @click="open = ! open" class="btn-secondary py-1.5">Rate</button>
                        @endif
                    </div>
                </div>
                @unless ($myReview)
                    <form x-show="open" x-cloak method="POST" action="{{ route('reviews.store', $trip) }}" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        <input type="hidden" name="rating" :value="rating">
                        <div class="flex gap-1" role="radiogroup" aria-label="Rating">
                            @for ($i = 1; $i <= 5; $i++)
                                <button type="button" @click="rating = {{ $i }}" class="text-2xl leading-none transition" :class="rating >= {{ $i }} ? 'text-amber-400' : 'text-slate-300 hover:text-amber-300'" aria-label="{{ $i }} star">★</button>
                            @endfor
                        </div>
                        <textarea name="comment" rows="2" class="input" placeholder="Optional comment for {{ $other->name }}"></textarea>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a href="{{ route('reports.create', ['user' => $other->id, 'ride' => $trip->ride_id]) }}" class="text-xs font-medium text-slate-400 hover:text-red-600">Report a problem</a>
                            <button class="btn-primary py-1.5" :disabled="rating === 0">Submit rating</button>
                        </div>
                    </form>
                @endunless
            </div>
        @empty
            <div class="card p-10 text-center">
                <p class="font-semibold text-slate-900">No trips yet</p>
                <p class="mt-1 text-sm text-slate-500">Completed rides show up here.</p>
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $trips->links() }}</div>
</x-app-layout>
