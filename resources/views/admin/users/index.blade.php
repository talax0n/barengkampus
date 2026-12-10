<x-app-layout>
    <x-slot name="title">Users</x-slot>
    <x-page-header title="Admin" />
    @include('admin._tabs')
    <x-input-error :messages="$errors->get('user')" class="mb-4" />
    <form method="GET" class="mb-4"><input name="q" value="{{ $q }}" placeholder="Search name, email or NIM" class="input max-w-sm"></form>
    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-5 py-3">Student</th><th class="px-5 py-3">Faculty</th><th class="px-5 py-3">Gender</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-5 py-3"><p class="font-medium text-slate-900">{{ $user->name }} @if($user->isAdmin())<span class="badge bg-slate-900 text-white">admin</span>@endif</p><p class="text-slate-500">{{ $user->email }} · {{ $user->nim }}</p></td>
                        <td class="px-5 py-3 text-slate-600">{{ $user->faculty?->name }}</td>
                        <td class="px-5 py-3">
                            <form method="POST" action="{{ route('admin.users.gender', $user) }}">@csrf
                                <select name="gender" onchange="this.form.submit()" class="input w-28 py-1">
                                    @foreach (\App\Enums\Gender::cases() as $g)<option value="{{ $g->value }}" @selected($user->gender === $g)>{{ $g->label() }}</option>@endforeach
                                </select>
                            </form>
                        </td>
                        <td class="px-5 py-3">@if ($user->isSuspended())<span class="badge bg-red-50 text-red-700 ring-1 ring-inset ring-red-200">Suspended</span>@else<span class="badge bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-200">Active</span>@endif</td>
                        <td class="px-5 py-3 text-right">
                            <form method="POST" action="{{ route($user->isSuspended() ? 'admin.users.unsuspend' : 'admin.users.suspend', $user) }}">@csrf
                                <button class="{{ $user->isSuspended() ? 'btn-secondary' : 'btn-danger' }} py-1.5">{{ $user->isSuspended() ? 'Reactivate' : 'Suspend' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-app-layout>
