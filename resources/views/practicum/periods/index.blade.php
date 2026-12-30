<x-app-layout title="Periode Praktikum">
    <x-slot name="header">
        <x-ui.page-header
            title="Periode Praktikum"
            subtitle="Kelola periode pelaksanaan praktikum (Semester Ganjil, Genap, atau periode khusus)."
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
        <x-ui.card>
            <h2 class="text-sm font-semibold text-ink">Tambah Periode Praktikum</h2>
            <form method="POST" action="{{ route('practicum.periods.store') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <x-input-label for="name" value="Nama Periode" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="Semester Ganjil 2026/2027" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="academic_year" value="Tahun Akademik" />
                        <x-text-input id="academic_year" name="academic_year" type="text" class="mt-1 block w-full tabular-nums" :value="old('academic_year', '2026/2027')" required placeholder="2026/2027" />
                    </div>
                    <div>
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status" class="mt-1 block h-9 w-full">
                            <option value="active" @selected(old('status', 'active') === 'active')>Aktif</option>
                            <option value="planned" @selected(old('status') === 'planned')>Direncanakan</option>
                            <option value="archived" @selected(old('status') === 'archived')>Arsip</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="start_date" value="Tanggal Mulai" />
                        <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full" :value="old('start_date')" />
                    </div>
                    <div>
                        <x-input-label for="end_date" value="Tanggal Selesai" />
                        <x-text-input id="end_date" name="end_date" type="date" class="mt-1 block w-full" :value="old('end_date')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="notes" value="Catatan (Opsional)" />
                    <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full">{{ old('notes') }}</textarea>
                </div>

                <x-primary-button class="w-full">Simpan Periode</x-primary-button>
            </form>
        </x-ui.card>

        <div class="lg:col-span-2">
            @if ($periods->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="Belum ada periode praktikum"
                        description="Buat periode praktikum terlebih dahulu untuk menambahkan mata praktikum dan kelas."
                    />
                </x-ui.card>
            @else
                <div class="divide-y divide-line rounded-lg border border-line bg-surface">
                    @foreach ($periods as $period)
                        <div x-data="{ editing: false }" class="p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-semibold text-ink">{{ $period->name }}</h3>
                                        <x-ui.badge :variant="$period->status === 'active' ? 'success' : ($period->status === 'archived' ? 'neutral' : 'warning')">
                                            {{ $period->statusLabel() }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-secondary">
                                        <span class="tabular-nums">{{ $period->academic_year }}</span>
                                        @if ($period->start_date || $period->end_date)
                                            &bull; <span class="tabular-nums">{{ \App\Support\Formatters::date($period->start_date) }} s/d {{ \App\Support\Formatters::date($period->end_date) }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-2 text-xs text-secondary">
                                        <strong class="font-medium tabular-nums text-ink">{{ $period->subjects_count }}</strong> Mata Praktikum &bull;
                                        <strong class="font-medium tabular-nums text-ink">{{ $period->classes_count }}</strong> Kelas
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('practicum.subjects', ['period_id' => $period->id]) }}" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                        Mata Praktikum
                                    </a>
                                    @if ($period->status !== 'archived')
                                        <form method="POST" action="{{ route('practicum.periods.archive', $period) }}" onsubmit="return confirm('Arsipkan periode ini?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                                Arsipkan
                                            </button>
                                        </form>
                                    @endif
                                    <button type="button" @click="editing = !editing" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('practicum.periods.destroy', $period) }}" onsubmit="return confirm('Hapus periode beserta seluruh mata praktikum, kelas, dan nilainya?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-danger hover:bg-danger-soft">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="editing" x-cloak class="mt-4 border-t border-line pt-4">
                                <form method="POST" action="{{ route('practicum.periods.update', $period) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <x-input-label value="Nama Periode" />
                                        <x-text-input name="name" type="text" class="mt-1 block w-full" :value="$period->name" required />
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <x-input-label value="Tahun" />
                                            <x-text-input name="academic_year" type="text" class="mt-1 block w-full" :value="$period->academic_year" required />
                                        </div>
                                        <div>
                                            <x-input-label value="Status" />
                                            <select name="status" class="mt-1 block h-9 w-full">
                                                <option value="active" @selected($period->status === 'active')>Aktif</option>
                                                <option value="planned" @selected($period->status === 'planned')>Direncanakan</option>
                                                <option value="archived" @selected($period->status === 'archived')>Arsip</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <x-input-label value="Mulai" />
                                            <x-text-input name="start_date" type="date" class="mt-1 block w-full" :value="$period->start_date?->toDateString()" />
                                        </div>
                                        <div>
                                            <x-input-label value="Selesai" />
                                            <x-text-input name="end_date" type="date" class="mt-1 block w-full" :value="$period->end_date?->toDateString()" />
                                        </div>
                                    </div>
                                    <div>
                                        <x-input-label value="Catatan" />
                                        <x-text-input name="notes" type="text" class="mt-1 block w-full" :value="$period->notes" />
                                    </div>
                                    <div class="flex justify-end gap-2 sm:col-span-2">
                                        <x-secondary-button type="button" @click="editing = false" class="h-8 text-xs">Batal</x-secondary-button>
                                        <x-primary-button class="h-8 text-xs">Simpan</x-primary-button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
