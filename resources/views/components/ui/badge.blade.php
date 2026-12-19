@props([
    'variant' => 'neutral',
])

@php
    $styles = [
        'neutral' => 'bg-subtle text-secondary',
        'primary' => 'bg-accent-soft text-accent',
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
    ];
    $classes = $styles[$variant] ?? $styles['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded px-2 py-0.5 text-[11px] font-medium leading-4 {$classes}"]) }}>
    {{ $slot }}
</span>
