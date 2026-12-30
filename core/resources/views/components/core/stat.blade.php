@props([
    'label',
    'value',
    'note' => null,
])

<div {{ $attributes->class('bis-stat') }}>
    <p class="bis-stat-label">{{ $label }}</p>
    <p class="bis-stat-value">{{ $value }}</p>

    @if ($note)
        <p class="bis-stat-note">{{ $note }}</p>
    @endif
</div>
