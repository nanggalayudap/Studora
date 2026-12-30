<x-app-layout title="Mata Praktikum">
    <x-slot name="header">
        <x-ui.page-header
            title="Mata Praktikum"
            subtitle="Kelola mata praktikum di setiap periode pelaksanaan."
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
            <h2 class="text-sm font-semibold text-ink">Tambah Mata Praktikum</h2>

            @if ($periods->isEmpty())
                <div class="mt-4">
                    <x-ui.empty-state
                        title="Belum ada periode praktikum"
                        description="Buat periode terlebih dahulu sebelum menambahkan mata praktikum."
                        actionLabel="Buat Periode"
                        :actionHref="route('practicum.periods')"
                    />
                </div>
            @else
                <form method="POST" action="{{ route('practicum.subjects.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <x-input-label for="practicum_period_id" value="Periode" />
                        <select id="practicum_period_id" name="practicum_period_id" required class="mt-1 block h-9 w-full">
                            @foreach ($periods as $p)
                                <option value="{{ $p->id }}" @selected((int) old('practicum_period_id', $selectedPeriodId) === $p->id)>
                                    {{ $p->name }} ({{ $p->academic_year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="code" value="Kode (Opsional)" />
                        <x-text-input id="code" name="code" type="text" class="mt-1 block w-full" :value="old('code')" placeholder="PRK-ALPRO" />
                    </div>

                    <div>
                        <x-input-label for="name" value="Nama Mata Praktikum" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="Algoritma & Pemrograman" />
                    </div>

                    <div>
                        <x-input-label for="description" value="Deskripsi (Opsional)" />
                        <textarea id="description" name="description" rows="2" class="mt-1 block w-full">{{ old('description') }}</textarea>
                    </div>

                    <x-primary-button class="w-full">Simpan Mata Praktikum</x-primary-button>
                </form>
            @endif
        </x-ui.card>

        <div class="space-y-4 lg:col-span-2">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('practicum.subjects') }}" class="flex flex-col gap-2.5 sm:flex-row">
                    <select name="period_id" class="h-9 sm:w-56">
                        <option value="">Semua Periode</option>
                        @foreach ($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === $p->id)>
                                {{ $p->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-text-input name="q" type="search" class="flex-1" :value="$search" placeholder="Cari kode atau nama mata praktikum..." />
                    <x-primary-button>Filter</x-primary-button>
                </form>
            </x-ui.card>

            @if ($subjects->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="Belum ada mata praktikum"
                        description="Tambahkan mata praktikum baru atau ubah filter periode."
                    />
                </x-ui.card>
            @else
                <div class="divide-y divide-line rounded-lg border border-line bg-surface">
                    @foreach ($subjects as $subject)
                        <div x-data="{ editing: false }" class="p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($subject->code)
                                            <span class="font-mono text-xs text-muted">{{ $subject->code }}</span>
                                        @endif
                                        <h3 class="text-sm font-semibold text-ink">{{ $subject->name }}</h3>
                                        <x-ui.badge variant="neutral">{{ $subject->classes_count }} Kelas</x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-secondary">{{ $subject->period->name }} ({{ $subject->period->academic_year }})</p>
                                    @if ($subject->description)
                                        <p class="mt-1.5 text-xs text-secondary">{{ $subject->description }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('practicum.classes', ['subject_id' => $subject->id, 'period_id' => $subject->practicum_period_id]) }}" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                        Lihat Kelas
                                    </a>
                                    <button type="button" @click="editing = !editing" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('practicum.subjects.destroy', $subject) }}" onsubmit="return confirm('Hapus mata praktikum beserta seluruh kelasnya?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-danger hover:bg-danger-soft">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="editing" x-cloak class="mt-4 border-t border-line pt-4">
                                <form method="POST" action="{{ route('practicum.subjects.update', $subject) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <x-input-label value="Periode" />
                                        <select name="practicum_period_id" class="mt-1 block h-9 w-full">
                                            @foreach ($periods as $p)
                                                <option value="{{ $p->id }}" @selected($subject->practicum_period_id === $p->id)>{{ $p->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <x-input-label value="Kode" />
                                        <x-text-input name="code" type="text" class="mt-1 block w-full" :value="$subject->code" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <x-input-label value="Nama Mata Praktikum" />
                                        <x-text-input name="name" type="text" class="mt-1 block w-full" :value="$subject->name" required />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <x-input-label value="Deskripsi" />
                                        <textarea name="description" rows="2" class="mt-1 block w-full">{{ $subject->description }}</textarea>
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
