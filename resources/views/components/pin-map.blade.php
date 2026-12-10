@props([
    'editable' => false,
    'lat' => null,
    'lng' => null,
    'latInput' => null,
    'lngInput' => null,
    'circleKm' => null,
    'markers' => [],
    'height' => 'h-80',
    'fit' => true,
])
<div data-pin-map-root {{ $attributes->merge(['class' => 'relative']) }}>
    <div data-pin-map
         data-campus='@json(['lat' => config('campus.lat'), 'lng' => config('campus.lng'), 'name' => config('campus.name')])'
         data-editable="{{ $editable ? 1 : 0 }}"
         data-fit="{{ $fit ? 1 : 0 }}"
         @if ($lat !== null) data-lat="{{ $lat }}" data-lng="{{ $lng }}" @endif
         @if ($latInput) data-lat-input="{{ $latInput }}" data-lng-input="{{ $lngInput }}" @endif
         @if ($circleKm) data-circle-km="{{ $circleKm }}" @endif
         data-markers='@json($markers)'
         class="{{ $height }} z-0 w-full overflow-hidden rounded-2xl border border-slate-200 bg-slate-100"></div>
    @if ($editable)
        <button type="button" data-locate class="absolute bottom-3 left-3 z-[500] inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow ring-1 ring-slate-200 hover:bg-slate-50">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg>
            Use my location
        </button>
    @endif
</div>
