@props([
    'label',
    'value',
    'hint' => null,
    'href' => null,
    'tone' => 'indigo',
])

@php
    $tag = $href ? 'a' : 'div';
    $toneClasses = match ($tone) {
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400',
        'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400',
        default => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400',
    };
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group block rounded-xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-xs transition hover:border-indigo-300 dark:hover:border-indigo-700']) }}>
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-100 tabular-nums">{{ $value }}</p>
            @if($hint)
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>
            @endif
        </div>
        @isset($icon)
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $toneClasses }}">
                {{ $icon }}
            </div>
        @endisset
    </div>
</{{ $tag }}>
