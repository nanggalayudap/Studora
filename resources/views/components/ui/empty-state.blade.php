@props([
    'title',
    'description',
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-md border border-dashed border-line px-4 py-7 text-center']) }}>
    <h4 class="text-sm font-medium text-ink">{{ $title }}</h4>
    <p class="mt-1 max-w-sm text-xs leading-relaxed text-secondary">{{ $description }}</p>
    @if($actionLabel && $actionHref)
        <a href="{{ $actionHref }}" class="mt-3.5 inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
            {{ $actionLabel }}
        </a>
    @endif
</div>
