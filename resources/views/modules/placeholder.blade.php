<x-app-layout :title="$meta['title']">
    <x-slot name="header">
        <x-ui.page-header
            :title="$meta['title']"
            :subtitle="$meta['description']"
        >
            <x-slot name="actions">
                <x-ui.badge variant="neutral">{{ $meta['section'] }} &bull; {{ $meta['phase'] }}</x-ui.badge>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    <x-ui.card>
        <div class="flex flex-col gap-6 md:flex-row md:items-start md:justify-between">
            <div class="max-w-2xl space-y-3">
                <div>
                    <h2 class="text-sm font-semibold text-ink">Ruang Lingkup Fitur Terjadwal</h2>
                    <p class="mt-1 text-xs leading-relaxed text-secondary">
                        Halaman ini terproteksi autentikasi dan dijadwalkan untuk implementasi penuh pada <strong class="text-ink">{{ $meta['phase'] }}</strong> sesuai roadmap di <code class="rounded bg-subtle px-1.5 py-0.5 text-[11px] text-ink">Studora_Project_Blueprint.md</code>.
                    </p>
                </div>

                <ul class="space-y-1.5 text-xs text-ink">
                    @foreach ($meta['items'] as $item)
                        <li class="flex items-center gap-2">
                            <svg class="h-3.5 w-3.5 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="shrink-0">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    &larr; Kembali ke Dashboard
                </a>
            </div>
        </div>
    </x-ui.card>
</x-app-layout>
