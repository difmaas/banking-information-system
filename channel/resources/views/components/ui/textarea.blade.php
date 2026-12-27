@props([
    'size' => 'default',
    'color' => null,
    'rows' => null,      // initial visible rows (native `rows` attribute)
    'maxRows' => null,   // optional growth cap — switches from native auto-grow to Alpine-driven sizing
])

@php
    $base = 'border-input placeholder:text-muted-foreground/70 focus-visible:border-ring focus-visible:ring-ring/15 aria-invalid:ring-destructive/20 aria-invalid:border-destructive flex field-sizing-content w-full rounded-2xl border-[1.5px] bg-card transition-[color,box-shadow] outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50';

    $sizes = [
        'sm' => 'min-h-16 px-3 py-2 text-sm',
        'default' => 'min-h-24 px-4 py-3 text-base md:text-sm',
        'lg' => 'min-h-28 px-4 py-3 text-base',
    ];

    // When `maxRows` is set Alpine drives the height explicitly via scrollHeight, so we drop
    // the native `field-sizing-content` auto-grow and hide the resize handle / overflow instead.
    $capped = $maxRows !== null;
    $classes = ($capped
        ? str_replace('field-sizing-content', 'resize-none overflow-hidden', $base)
        : $base).' '.($sizes[$size] ?? $sizes['default']);

    // `color` brands the focus ring + selection locally (overrides the ring/primary tokens).
    $colorStyle = $color ? "--ring: {$color}; --primary: {$color}; --primary-foreground: #ffffff;" : '';
    $userStyle = (string) $attributes->get('style', '');
    $style = trim($colorStyle.($colorStyle && $userStyle ? ' ' : '').$userStyle);
    $attributes = $attributes->except('style');
@endphp

<textarea
    data-slot="textarea"
    data-size="{{ $size }}"
    @if ($rows !== null) rows="{{ (int) $rows }}" @endif
    @if ($style) style="{{ $style }}" @endif
    @if ($capped)
        x-data="{
            maxRows: {{ (int) $maxRows }},
            resize() {
                const el = this.$el;
                // Reset so the element can shrink as well as grow.
                el.style.height = 'auto';
                let target = el.scrollHeight;
                const cs = getComputedStyle(el);
                let lh = parseFloat(cs.lineHeight);
                if (isNaN(lh)) lh = parseFloat(cs.fontSize) * 1.2;
                const pad = parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom);
                const border = parseFloat(cs.borderTopWidth) + parseFloat(cs.borderBottomWidth);
                const cap = (lh * this.maxRows) + pad + border;
                if (target > cap) {
                    target = cap;
                    el.style.overflowY = 'auto';
                } else {
                    el.style.overflowY = 'hidden';
                }
                el.style.height = target + 'px';
            },
        }"
        x-init="$nextTick(() => resize())"
        @input="resize()"
    @endif
    {{ $attributes->twMerge($classes) }}
>{{ $slot }}</textarea>