@props(['compact' => false])

<span {{ $attributes->class('bis-brand') }}>
    <span class="bis-brand-mark">B</span>

    @unless ($compact)
        <span class="bis-brand-text">
            <span class="bis-brand-wordmark">
                BIS <span class="bis-brand-wordmark-muted">Core</span>
            </span>
            <span class="bis-brand-sub">Back-Office</span>
        </span>
    @endunless
</span>
