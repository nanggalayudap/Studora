@props([
    'padding' => 'p-5',
])

<div {{ $attributes->merge(['class' => "rounded-lg border border-line bg-surface {$padding}"]) }}>
    {{ $slot }}
</div>
