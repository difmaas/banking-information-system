<tr
    data-slot="table-row"
    {{ $attributes->twMerge('border-b border-border last:border-0 hover:bg-accent/50 data-[state=selected]:bg-accent transition-colors') }}
>
    {{ $slot }}
</tr>
