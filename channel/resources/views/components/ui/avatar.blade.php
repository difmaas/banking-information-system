<span
    data-slot="avatar"
    x-data="{ loaded: false, error: false }"
    {{ $attributes->twMerge('border-foreground relative flex size-8 shrink-0 overflow-hidden rounded-full border-[1.5px]') }}
>
    {{ $slot }}
</span>
