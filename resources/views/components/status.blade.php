@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : $status;
    $class = match ($value) {
        'approved', 'accepted', 'completed', 'actioned' => 'bg-brand-50 text-brand-800 ring-brand-200',
        'pending', 'full', 'in_progress' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'rejected', 'cancelled' => 'bg-red-50 text-red-700 ring-red-200',
        'open' => 'bg-sky-50 text-sky-800 ring-sky-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };
@endphp
<span {{ $attributes->merge(['class' => "badge ring-1 ring-inset $class"]) }}>{{ ucfirst(str_replace('_', ' ', $value)) }}</span>
