@props([
    'label',
    'value',
    'note' => null,
    'accent' => 'lime',
])

<div {{ $attributes->class('bis-stat bis-accent-'.$accent) }}>
    <p class="bis-stat-label">{{ $label }}</p>
    <p class="bis-stat-value">{{ $value }}</p>

    @if ($note)
        <p class="bis-stat-note">{{ $note }}</p>
    @endif
</div>
