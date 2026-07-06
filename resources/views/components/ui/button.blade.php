@props([
    'href' => null,
    'variant' => 'primary',
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold uppercase tracking-wider shadow-sm transition focus:outline-none focus:ring-2 disabled:opacity-50';
    $variants = [
        'primary' => 'bg-amber-700 text-white hover:bg-amber-800 focus:ring-amber-300 active:bg-amber-900',
        'secondary' => 'border border-stone-300 bg-white text-stone-700 hover:bg-stone-100 focus:ring-stone-200',
        'danger' => 'border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 focus:ring-rose-200',
    ];
    $classes = $base.' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
