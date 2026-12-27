@props([
    'onDark' => false,
    'compact' => false,
])

@php
    $markSize = $compact ? 'size-8 text-base rounded-xl' : 'size-10 text-lg rounded-2xl';
    $wordSize = $compact ? 'text-base' : 'text-lg';
@endphp

<span {{ $attributes->twMerge('inline-flex items-center gap-2.5') }}>
    <span @class([
        'flex shrink-0 items-center justify-center font-black leading-none tracking-tighter shadow-sm',
        $markSize,
        'border-[1.5px] border-foreground bg-white text-foreground' => $onDark,
        'border-[1.5px] border-foreground bg-primary text-primary-foreground' => ! $onDark,
    ])>
        B
    </span>
    <span @class(['font-extrabold tracking-tight', $wordSize, 'text-white' => $onDark, 'text-foreground' => ! $onDark])>
        BIS
        <span @class([
            'font-medium',
            'text-brand-lime' => $onDark,
            'text-muted-foreground' => ! $onDark,
        ])>Portal</span>
    </span>
</span>
