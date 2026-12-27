@props([
    'heading' => null,
    'subheading' => null,
    'framed' => true,
])

<div class="flex items-start gap-6 max-md:flex-col">
    <div class="w-full md:w-56">
        <x-ui.card class="p-2">
            <nav class="flex flex-col gap-1" aria-label="{{ __('Pengaturan') }}">
                @php
                    $settingsNavigation = [
                        ['label' => __('Profil'), 'href' => route('customer.profile'), 'active' => request()->routeIs('customer.profile'), 'icon' => 'user-round'],
                        ['label' => __('Dokumen'), 'href' => route('customer.documents'), 'active' => request()->routeIs('customer.documents'), 'icon' => 'file-text'],
                        ['label' => __('Keamanan'), 'href' => route('security.edit'), 'active' => request()->routeIs('security.edit'), 'icon' => 'lock'],
                    ];
                @endphp

                @foreach ($settingsNavigation as $item)
                    <x-ui.button
                        href="{{ $item['href'] }}"
                        variant="ghost"
                        :class="'w-full justify-start rounded-full '.($item['active'] ? 'bg-primary text-primary-foreground hover:bg-primary hover:text-primary-foreground' : '')"
                        :aria-current="$item['active'] ? 'page' : null"
                        wire:navigate
                    >
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-4" />
                        {{ $item['label'] }}
                    </x-ui.button>
                @endforeach
            </nav>
        </x-ui.card>
    </div>

    @if ($framed)
        <x-ui.card class="w-full max-w-2xl p-5 sm:p-7">
            <span class="h-1.5 w-10 rounded-full border-[1.5px] border-foreground bg-brand-pink"></span>
            <h2 class="mt-3 text-xl font-extrabold tracking-tight">{{ $heading ?? '' }}</h2>
            <p class="mt-1 text-sm text-muted-foreground">{{ $subheading ?? '' }}</p>

            <div class="mt-5 w-full max-w-xl">
                {{ $slot }}
            </div>
        </x-ui.card>
    @else
        <div class="min-w-0 flex-1">
            {{ $slot }}
        </div>
    @endif
</div>
