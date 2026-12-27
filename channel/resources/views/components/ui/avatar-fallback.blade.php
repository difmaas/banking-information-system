<span
    data-slot="avatar-fallback"
    x-show="error || ! loaded"
    {{ $attributes->twMerge('bg-brand-lime text-foreground flex size-full items-center justify-center rounded-full text-sm font-bold') }}
>
    {{ $slot }}
</span>
