@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div>
        <h1 class="text-lg font-semibold tracking-tight text-ink sm:text-xl">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-0.5 text-sm text-secondary">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
