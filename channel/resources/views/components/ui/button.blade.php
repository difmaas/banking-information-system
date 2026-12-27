@props([
    'variant' => 'default',
    'size' => 'default',
    'href' => null,
    'type' => 'button',
    'as' => null,
    'color' => null,            // any CSS color → recolors the button (overrides the primary token locally)
    'colorForeground' => null,  // optional label colour for `color`; defaults to white
])

@php
    $base = "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full text-sm font-semibold transition-all disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 aria-invalid:border-destructive";

    // Local theme override: setting `color` rewrites the primary/secondary/ring tokens on this
    // element only, so the existing token-driven classes recolor — no bespoke styling needed.
    // (The same trick works for any subtree: wrap it in a div with `style="--primary: ..."`.)
    $colorStyle = '';
    if ($color) {
        $colorStyle = "--primary: {$color}; --secondary: {$color}; --ring: {$color}; --primary-foreground: ".($colorForeground ?: '#ffffff').';';
    }
    $userStyle = (string) $attributes->get('style', '');
    $style = trim($colorStyle.($colorStyle && $userStyle ? ' ' : '').$userStyle);
    $attributes = $attributes->except('style');

    $variants = [
        'default' => 'border-[1.5px] border-foreground bg-primary text-primary-foreground shadow-sm hover:bg-primary/90 active:translate-x-[2px] active:translate-y-[2px] active:shadow-none',
        'destructive' => 'border-[1.5px] border-foreground bg-destructive text-white shadow-sm hover:bg-destructive/90 focus-visible:ring-destructive/20 active:translate-x-[2px] active:translate-y-[2px] active:shadow-none',
        'outline' => 'border-[1.5px] border-foreground bg-card text-foreground shadow-sm hover:bg-accent hover:text-accent-foreground active:translate-x-[2px] active:translate-y-[2px] active:shadow-none',
        'secondary' => 'border-[1.5px] border-foreground bg-secondary text-secondary-foreground shadow-sm hover:bg-accent active:translate-x-[2px] active:translate-y-[2px] active:shadow-none',
        'ghost' => 'border-[1.5px] border-transparent hover:border-foreground hover:bg-accent hover:text-accent-foreground',
        'link' => 'text-primary font-semibold underline-offset-4 hover:underline',
    ];

    $sizes = [
        'default' => 'h-10 px-5 py-2 has-[>svg]:px-4',
        'xs' => 'h-7 gap-1 rounded-full px-2.5 text-xs has-[>svg]:px-2 [&_svg:not([class*=size-])]:size-3.5',
        'sm' => 'h-8 rounded-full gap-1.5 px-3.5 has-[>svg]:px-3',
        'lg' => 'h-11 rounded-full px-6 has-[>svg]:px-5',
        'icon' => 'size-10',
        'icon-xs' => 'size-7 [&_svg:not([class*=size-])]:size-3.5',
        'icon-sm' => 'size-8',
        'icon-lg' => 'size-11',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['default']).' '.($sizes[$size] ?? $sizes['default']);

    // Element polymorphism: explicit `as`/`tag`, else <a> when `href`, else <button>.
    // `type` is emitted only for a real <button>; `href` only for an <a>.
    $tag = $as ?: ($href ? 'a' : 'button');
@endphp

{{-- The base classes already size & space svgs (gap + [&_svg] sizing), so `before`/`after`
     icon slots need no per-call-site markup. --}}
<{{ $tag }}
    data-slot="button"
    @if ($tag === 'a' && $href) href="{{ $href }}" @endif
    @if ($tag === 'button') type="{{ $type }}" @endif
    @if ($style) style="{{ $style }}" @endif
    {{ $attributes->twMerge($classes) }}
>
    @isset($before) {{ $before }}@endisset
    {{ $slot }}
    @isset($after) {{ $after }}@endisset
</{{ $tag }}>
