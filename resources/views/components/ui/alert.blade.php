@props([
    'type' => 'info',
])

@php
    $styles = [
        'success' => 'border-l-success bg-success-soft text-ink',
        'warning' => 'border-l-warning bg-warning-soft text-ink',
        'danger' => 'border-l-danger bg-danger-soft text-ink',
        'info' => 'border-l-accent bg-accent-soft text-ink',
    ];
    $classes = $styles[$type] ?? $styles['info'];
@endphp

<div {{ $attributes->merge(['class' => "rounded-md border border-line border-l-2 px-4 py-3 text-sm {$classes}"]) }}>
    {{ $slot }}
</div>
