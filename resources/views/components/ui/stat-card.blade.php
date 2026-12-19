@props([
    'label',
    'value',
    'hint' => null,
    'href' => null,
    'tone' => 'neutral',
])

@php
    $tag = $href ? 'a' : 'div';
    $valueTone = match ($tone) {
        'danger' => 'text-danger',
        'success' => 'text-success',
        'warning' => 'text-warning',
        default => 'text-ink',
    };
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'block rounded-lg border border-line bg-surface p-4 transition-colors' . ($href ? ' hover:border-line-strong' : '')]) }}>
    <p class="text-xs font-medium text-secondary">{{ $label }}</p>
    <p class="mt-1.5 text-xl font-semibold tracking-tight tabular-nums {{ $valueTone }}">{{ $value }}</p>
    @if($hint)
        <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
    @endif
</{{ $tag }}>
