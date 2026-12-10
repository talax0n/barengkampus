<x-app-layout>
    <x-slot name="title">Become a driver</x-slot>
    <div class="mx-auto max-w-2xl">
        <x-page-header title="Become a driver" subtitle="Offer empty seats on your commute and split fuel costs. An admin checks your documents first." />

        @if ($profile && $profile->status->value !== 'rejected')
            <div class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-slate-900">Your application</h2>
                    <x-status :status="$profile->status" />
                </div>
                @if ($profile->status->value === 'pending')
                    <p class="mt-3 text-sm text-slate-600">We're reviewing your SIM, student ID and STNK. You'll get a notification when it's done.</p>
                @elseif ($profile->status->value === 'approved')
                    <p class="mt-3 text-sm text-slate-600">You're an approved driver.</p>
                    <a href="{{ route('rides.create') }}" class="btn-primary mt-4">Offer a ride</a>
                @else
                    <p class="mt-3 text-sm text-slate-600">Rejected: {{ $profile->admin_note }}</p>
                @endif
            </div>
        @else
            @if ($profile)
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">Your last application was rejected: {{ $profile->admin_note }}. Fix it and apply again.</div>
            @endif
            <form method="POST" action="{{ route('driver.apply') }}" enctype="multipart/form-data" class="card space-y-8 p-6">
                @csrf
                <section class="space-y-5">
                    <h2 class="font-semibold text-slate-900">1. Your documents</h2>
                    @foreach (['sim' => 'SIM (driving license)', 'ktm' => 'KTM (student ID card)'] as $field => $label)
                        <div>
                            <x-input-label :for="$field" :value="$label" />
                            <input id="{{ $field }}" name="{{ $field }}" type="file" accept="image/*,application/pdf" required class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                            <x-input-error :messages="$errors->get($field)" />
                        </div>
                    @endforeach
                    <p class="text-xs text-slate-500">Files are private. Only you and campus admins can see them. JPG, PNG or PDF, max 1.2 MB each.</p>
                </section>
                <section class="space-y-5 border-t border-slate-200 pt-8">
                    <h2 class="font-semibold text-slate-900">2. Your vehicle</h2>
                    @include('vehicles._fields')
                </section>
                <x-primary-button class="w-full">Send application</x-primary-button>
            </form>
        @endif
    </div>
</x-app-layout>
