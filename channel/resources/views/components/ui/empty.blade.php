<div
    data-slot="empty"
    {{ $attributes->twMerge('flex min-w-0 flex-1 flex-col items-center justify-center gap-6 rounded-3xl border-[1.5px] border-dashed border-foreground/25 bg-muted/40 p-6 text-center text-balance md:p-12') }}
>
    {{ $slot }}
</div>
