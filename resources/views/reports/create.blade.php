<x-app-layout>
    <x-slot name="title">Report</x-slot>
    <div class="mx-auto max-w-xl">
        <x-page-header :title="'Report '.$reported->name" subtitle="Reports go to campus admins only. The person won't see who reported them." />
        <form method="POST" action="{{ route('reports.store', $reported) }}" class="card space-y-5 p-6">
            @csrf
            <input type="hidden" name="ride_id" value="{{ $rideId }}">
            <div>
                <x-input-label for="reason" value="What happened?" />
                <select id="reason" name="reason" class="input" required>
                    @foreach ($reasons as $value => $label)
                        <option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('reason')" />
            </div>
            <div>
                <x-input-label for="body" value="Details" />
                <textarea id="body" name="body" rows="5" class="input" required>{{ old('body') }}</textarea>
                <x-input-error :messages="$errors->get('body')" />
            </div>
            <x-primary-button class="w-full">Send report</x-primary-button>
        </form>
        <form method="POST" action="{{ route('blocks.store', $reported) }}" class="mt-4 text-center">
            @csrf
            <button class="text-sm font-medium text-slate-500 hover:text-red-600">Also block {{ $reported->name }}</button>
            <x-input-error :messages="$errors->get('block')" />
        </form>
    </div>
</x-app-layout>
