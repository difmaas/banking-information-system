@props(['variant' => 'default'])

@php
    $variants = [
        // Simple padded box — the dominant use case. Put any content inside directly.
        'default' => 'bg-card text-card-foreground rounded-3xl border-[1.5px] border-foreground shadow',
        // Sectioned layout for card-header / card-content / card-footer. Those parts each
        // supply their own px-6, so this adds py-6 only (never px) to avoid double padding.
        'sectioned' => 'bg-card text-card-foreground flex flex-col gap-6 rounded-3xl border-[1.5px] border-foreground py-6 shadow',
    ];

    $classes = $variants[$variant] ?? $variants['default'];
@endphp

<div data-slot="card" {{ $attributes->twMerge($classes) }}>{{ $slot }}</div>
