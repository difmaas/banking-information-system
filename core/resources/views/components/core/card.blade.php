@props([
    'title' => null,
    'description' => null,
    'meta' => null,
])

<div {{ $attributes->class('bis-card') }}>
    @if ($title || $meta || isset($actions))
        <div class="bis-card-header">
            <div class="min-w-0">
                @if ($title)
                    <h3 class="bis-card-title">{{ $title }}</h3>
                @endif

                @if ($description)
                    <p class="bis-card-desc">{{ $description }}</p>
                @endif
            </div>

            @if ($meta || isset($actions))
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($meta)
                        <span class="text-xs text-bis-muted-foreground">{{ $meta }}</span>
                    @endif

                    {{ $actions ?? '' }}
                </div>
            @endif
        </div>
    @endif

    {{ $slot }}
</div>
