<th
    data-slot="table-head"
    @unless ($attributes->has('scope')) scope="col" @endunless
    {{ $attributes->twMerge('text-muted-foreground h-11 px-3 text-start align-middle text-[11px] font-bold tracking-wider uppercase whitespace-nowrap [&:has([role=checkbox])]:pe-0 [&>[role=checkbox]]:translate-y-[2px]') }}
>
    {{ $slot }}
</th>
