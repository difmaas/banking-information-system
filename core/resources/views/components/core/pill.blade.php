@props([
    'tone' => 'neutral',
])

<span {{ $attributes->class('bis-pill bis-pill-'.$tone) }}>
    {{ $slot }}
</span>
