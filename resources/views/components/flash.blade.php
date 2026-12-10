@if (session('status') && session('status') !== 'verification-link-sent' && ! str_starts_with(session('status'), 'profile') && ! str_starts_with(session('status'), 'password'))
    <div class="mb-6 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">{{ session('status') }}</div>
@endif
@if ($errors->has('ride'))
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('ride') }}</div>
@endif
