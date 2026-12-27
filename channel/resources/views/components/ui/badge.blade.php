@props([
    'variant' => 'default',
    'tone' => null,
    'size' => 'default',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center rounded-full border font-bold w-fit whitespace-nowrap shrink-0 [&>svg]:size-3 gap-1 [&>svg]:pointer-events-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 aria-invalid:border-destructive transition-[color,box-shadow] overflow-hidden';

    // Padding / type scale. Literal strings for the Tailwind scanner.
    $sizes = [
        'sm' => 'px-2 py-0.5 text-[10px]',
        'default' => 'px-2.5 py-1 text-xs',
        'lg' => 'px-3 py-1 text-sm [&>svg]:size-3.5',
    ];
    $sizeCls = $sizes[$size] ?? $sizes['default'];

    // Brand variants (unchanged) — used when no `tone` is given.
    $variants = [
        'default' => 'border-foreground bg-primary text-primary-foreground [a&]:hover:bg-primary/90',
        'secondary' => 'border-foreground bg-secondary text-secondary-foreground [a&]:hover:bg-secondary/90',
        'destructive' => 'border-foreground bg-destructive text-white [a&]:hover:bg-destructive/90 focus-visible:ring-destructive/20',
        'outline' => 'border-foreground bg-card text-foreground [a&]:hover:bg-accent [a&]:hover:text-accent-foreground',
    ];

    // Semantic status tones. When `tone` is set, `variant` selects intensity:
    // soft (default) | solid | outline. Literal class strings (not interpolated) so
    // Tailwind's source scanner generates them.
    $tones = [
        'success' => [
            'soft' => 'border-success/40 bg-success/10 text-success',
            'solid' => 'border-transparent bg-success text-success-foreground',
            'outline' => 'text-success border-success',
        ],
        'warning' => [
            'soft' => 'border-warning/40 bg-warning/10 text-warning',
            'solid' => 'border-transparent bg-warning text-warning-foreground',
            'outline' => 'text-warning border-warning',
        ],
        'danger' => [
            'soft' => 'border-destructive/40 bg-destructive/10 text-destructive',
            'solid' => 'border-transparent bg-destructive text-destructive-foreground',
            'outline' => 'text-destructive border-destructive',
        ],
        'info' => [
            'soft' => 'border-info/40 bg-info/10 text-info',
            'solid' => 'border-transparent bg-info text-info-foreground',
            'outline' => 'text-info border-info',
        ],
        'neutral' => [
            'soft' => 'border-foreground/20 bg-muted text-muted-foreground',
            'solid' => 'border-transparent bg-foreground text-background',
            'outline' => 'text-muted-foreground border-foreground/40',
        ],
    ];

    if ($tone && isset($tones[$tone])) {
        $intensity = in_array($variant, ['soft', 'solid', 'outline'], true) ? $variant : 'soft';
        $classes = $base.' '.$sizeCls.' '.$tones[$tone][$intensity];
    } else {
        $classes = $base.' '.$sizeCls.' '.($variants[$variant] ?? $variants['default']);
    }
@endphp

@if ($href)
    <a href="{{ $href }}" data-slot="badge" {{ $attributes->twMerge($classes) }}>{{ $slot }}</a>
@else
    <span data-slot="badge" {{ $attributes->twMerge($classes) }}>{{ $slot }}</span>
@endif
