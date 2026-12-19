@props([
    'title',
    'description',
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-lg border border-dashed border-slate-200 dark:border-slate-800 px-4 py-8 text-center']) }}>
    @isset($icon)
        <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
            {{ $icon }}
        </div>
    @endisset
    <h4 class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $title }}</h4>
    <p class="mt-1 max-w-sm text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $description }}</p>
    @if($actionLabel && $actionHref)
        <a href="{{ $actionHref }}" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-slate-700 dark:bg-indigo-600 dark:hover:bg-indigo-500">
            {{ $actionLabel }}
        </a>
    @endif
</div>
