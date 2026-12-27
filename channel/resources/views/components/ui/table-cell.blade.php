<td
    data-slot="table-cell"
    {{ $attributes->twMerge('px-3 py-3.5 align-middle whitespace-nowrap [&:has([role=checkbox])]:pe-0 [&>[role=checkbox]]:translate-y-[2px]') }}
>
    {{ $slot }}
</td>
