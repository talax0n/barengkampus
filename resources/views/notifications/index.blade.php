<x-app-layout>
    <x-slot name="title">Notifications</x-slot>
    <x-page-header title="Notifications">
        <x-slot name="actions">
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn-secondary">Mark all as read</button></form>
            @endif
        </x-slot>
    </x-page-header>
    <div class="card divide-y divide-slate-100">
        @forelse ($notifications as $n)
            <a href="{{ $n->data['url'] ?? '#' }}" class="flex items-start gap-3 px-5 py-4 hover:bg-slate-50">
                <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-full', 'bg-brand-600' => ! $n->read_at, 'bg-transparent' => $n->read_at])></span>
                <div class="min-w-0">
                    <p @class(['text-sm', 'font-medium text-slate-900' => ! $n->read_at, 'text-slate-600' => $n->read_at])>{{ $n->data['message'] ?? '' }}</p>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</p>
                </div>
            </a>
        @empty
            <p class="px-5 py-8 text-center text-sm text-slate-500">You're all caught up.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</x-app-layout>
