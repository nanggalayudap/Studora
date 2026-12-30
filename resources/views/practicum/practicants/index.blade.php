<x-app-layout title="Data Praktikan">
    <x-slot name="header">
        <x-ui.page-header
            title="Master Data Praktikan"
            subtitle="Satu NIM untuk satu record praktikan yang dapat digunakan kembali di berbagai kelas dan periode."
        />
    </x-slot>

    @if (session('status'))
        <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert type="danger">
            <ul class="list-disc space-y-1 ps-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Tambah Praktikan (Manual)</h2>
                <form method="POST" action="{{ route('practicum.practicants.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <x-input-label for="nim" value="NIM (Unik)" />
                        <x-text-input id="nim" name="nim" type="text" class="mt-1 block w-full font-mono uppercase" :value="old('nim')" required placeholder="24051214001" />
                    </div>
                    <div>
                        <x-input-label for="full_name" value="Nama Lengkap" />
                        <x-text-input id="full_name" name="full_name" type="text" class="mt-1 block w-full" :value="old('full_name')" required />
                    </div>
                    <div>
                        <x-input-label for="notes" value="Catatan (Opsional)" />
                        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full">{{ old('notes') }}</textarea>
                    </div>
                    <x-primary-button class="w-full">Simpan Praktikan</x-primary-button>
                </form>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Input Massal Manual</h2>
                <p class="mt-0.5 text-xs text-secondary">Satu praktikan per baris (<code class="rounded bg-subtle px-1 py-0.5 text-[11px]">NIM, Nama Lengkap</code>). Tanpa upload PDF/OCR.</p>
                <form method="POST" action="{{ route('practicum.practicants.bulk') }}" class="mt-4 space-y-3">
                    @csrf
                    <textarea name="bulk_rows" rows="5" required class="block w-full font-mono text-xs" placeholder="24051214001, Ahmad Pratama&#10;24051214002, Siti Nurhaliza">{{ old('bulk_rows') }}</textarea>
                    <x-secondary-button type="submit" class="w-full">Simpan Massal</x-secondary-button>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-4 lg:col-span-2">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('practicum.practicants') }}" class="flex gap-2.5">
                    <x-text-input name="q" type="search" class="flex-1" :value="$search" placeholder="Cari berdasarkan NIM atau nama lengkap..." />
                    <x-primary-button>Cari</x-primary-button>
                </form>
            </x-ui.card>

            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Daftar Praktikan</h2>
                    <span class="text-xs tabular-nums text-secondary">{{ $practicants->total() }} total</span>
                </div>

                <div class="p-5">
                    @if ($practicants->isEmpty())
                        <x-ui.empty-state
                            title="Belum ada data praktikan"
                            description="Tambahkan praktikan secara manual melalui form di samping."
                        />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($practicants as $practicant)
                                <div x-data="{ editing: false }" class="py-3 first:pt-0 last:pb-0">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-xs font-semibold tabular-nums text-accent">{{ $practicant->nim }}</span>
                                                <span class="text-sm font-medium text-ink">{{ $practicant->full_name }}</span>
                                                <x-ui.badge variant="neutral">{{ $practicant->enrollments_count }} kelas</x-ui.badge>
                                            </div>
                                            @if ($practicant->enrollments->isNotEmpty())
                                                <p class="mt-0.5 text-xs text-secondary">
                                                    Kelas: {{ $practicant->enrollments->map(fn ($e) => $e->practicumClass->name)->implode(', ') }}
                                                </p>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="editing = !editing" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('practicum.practicants.destroy', $practicant) }}" onsubmit="return confirm('Hapus praktikan ini dari sistem beserta seluruh enrollment dan nilainya?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-danger hover:bg-danger-soft">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <div x-show="editing" x-cloak class="mt-3 border-t border-line pt-3">
                                        <form method="POST" action="{{ route('practicum.practicants.update', $practicant) }}" class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            @csrf
                                            @method('PUT')
                                            <x-text-input name="nim" type="text" class="font-mono text-xs uppercase" :value="$practicant->nim" required />
                                            <x-text-input name="full_name" type="text" class="text-xs" :value="$practicant->full_name" required />
                                            <div class="flex justify-end gap-2">
                                                <x-secondary-button type="button" @click="editing = false" class="h-8 text-xs">Batal</x-secondary-button>
                                                <x-primary-button class="h-8 text-xs">Simpan</x-primary-button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            {{ $practicants->links() }}
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
