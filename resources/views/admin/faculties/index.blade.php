<x-app-layout>
    <x-slot name="title">Faculties</x-slot>
    <x-page-header title="Admin" />
    @include('admin._tabs')
    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="card divide-y divide-slate-100">
            @foreach ($faculties as $faculty)
                <form method="POST" action="{{ route('admin.faculties.update', $faculty) }}" class="flex items-center gap-3 px-5 py-3">
                    @csrf @method('PATCH')
                    <input name="name" value="{{ $faculty->name }}" class="input flex-1 border-transparent hover:border-slate-300">
                    <span class="w-24 text-right text-sm text-slate-500">{{ $faculty->users_count }} students</span>
                    <button class="btn-secondary py-1.5">Save</button>
                </form>
            @endforeach
        </div>
        <form method="POST" action="{{ route('admin.faculties.store') }}" class="card h-fit space-y-4 p-5">
            @csrf
            <h2 class="font-semibold text-slate-900">Add faculty</h2>
            <x-text-input name="name" required placeholder="School of …" />
            <x-input-error :messages="$errors->get('name')" />
            <x-primary-button class="w-full">Add</x-primary-button>
        </form>
    </div>
</x-app-layout>
