@if ($isDriver)
    @php $open = $ride->requests->whereIn('status.value', ['pending', 'accepted'])->sortBy(fn ($r) => $r->status->value === 'accepted' ? 0 : 1); @endphp
    <div class="card">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Passengers</h2>
            <span class="text-sm text-slate-500">{{ $ride->requests->where('status.value', 'accepted')->count() }} / {{ $ride->seats_offered }} seats filled</span>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($open as $req)
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900">{{ $req->passenger->name }} <x-status :status="$req->status" class="ml-1" /></p>
                        <p class="text-sm text-slate-500">
                            {{ number_format(\App\Support\Geo::km($ride->lat, $ride->lng, $req->lat, $req->lng), 1) }} km from your pin
                            @if ($r = $req->passenger->averageRating()) · ★ {{ $r }} @endif
                        </p>
                        @if ($req->note)<p class="mt-1 text-sm text-slate-600">“{{ $req->note }}”</p>@endif
                    </div>
                    <div class="flex gap-2">
                        @if ($req->status->value === 'pending' && $ride->status->value === 'open')
                            <form method="POST" action="{{ route('requests.reject', $req) }}">@csrf<button class="btn-secondary py-1.5">Decline</button></form>
                            <form method="POST" action="{{ route('requests.accept', $req) }}">@csrf<button class="btn-primary py-1.5">Accept</button></form>
                        @elseif ($req->status->value === 'accepted')
                            <a href="{{ $req->passenger->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-secondary py-1.5">WhatsApp</a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-slate-500">No requests yet. Students nearby will see your ride in search.</p>
            @endforelse
        </div>
    </div>
@endif
