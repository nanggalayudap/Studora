<x-app-layout :title="$meta['title']">
    <x-slot name="header">
        <x-ui.page-header
            :title="$meta['title']"
            :subtitle="$meta['description']"
        >
            <x-slot name="actions">
                <x-ui.badge variant="primary">{{ $meta['section'] }} &bull; {{ $meta['phase'] }}</x-ui.badge>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    <x-ui.card>
        <div class="flex flex-col gap-6 md:flex-row md:items-start md:justify-between">
            <div class="max-w-2xl space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Ruang Lingkup Fitur Terjadwal</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Halaman ini sudah terproteksi autentikasi dan siap diisi implementasi penuh pada <strong>{{ $meta['phase'] }}</strong> sesuai roadmap di <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs dark:bg-slate-800">Studora_Project_Blueprint.md</code>.
                    </p>
                </div>

                <ul class="space-y-2 text-sm text-slate-700 dark:text-slate-300">
                    @foreach ($meta['items'] as $item)
                        <li class="flex items-center gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-400">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                            </span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="shrink-0">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    &larr; Kembali ke Dashboard
                </a>
            </div>
        </div>
    </x-ui.card>
</x-app-layout>
