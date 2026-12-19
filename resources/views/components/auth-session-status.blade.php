@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-md border border-line border-l-2 border-l-success bg-success-soft px-3.5 py-2.5 text-xs font-medium text-ink']) }}>
        {{ $status }}
    </div>
@endif
