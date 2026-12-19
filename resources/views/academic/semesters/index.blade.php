<x-app-layout title="Manajemen Semester">
    <x-slot name="header">
        <x-ui.page-header
            title="Manajemen Semester"
            subtitle="Kelola daftar semester akademik. Hanya satu semester dapat berstatus aktif pada satu waktu."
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
        {{-- Form Tambah Semester --}}
        <x-ui.card>
            <h2 class="text-sm font-semibold text-ink">Tambah Semester Baru</h2>
            <p class="mt-0.5 text-xs text-secondary">Contoh: Semester Ganjil 2026/2027.</p>

            <form method="POST" action="{{ route('academic.semesters.store') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <x-input-label for="name" value="Nama / Label Semester" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="Semester 5 - Ganjil" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="academic_year" value="Tahun Akademik" />
                        <x-text-input id="academic_year" name="academic_year" type="text" class="mt-1 block w-full tabular-nums" :value="old('academic_year', '2026/2027')" required placeholder="2026/2027" />
                    </div>
                    <div>
                        <x-input-label for="semester_type" value="Tipe Semester" />
                        <select id="semester_type" name="semester_type" class="mt-1 block h-9 w-full">
                            <option value="ganjil" @selected(old('semester_type') === 'ganjil')>Ganjil</option>
                            <option value="genap" @selected(old('semester_type') === 'genap')>Genap</option>
                            <option value="pendek" @selected(old('semester_type') === 'pendek')>Pendek / Antara</option>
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

                <label class="flex items-center gap-2 pt-0.5 text-xs text-secondary">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-line bg-surface text-accent focus:ring-accent" @checked(old('is_active'))>
                    <span>Tetapkan sebagai semester aktif sekarang</span>
                </label>

                <x-primary-button class="w-full">Simpan Semester</x-primary-button>
            </form>
        </x-ui.card>

        {{-- Daftar Semester --}}
        <div class="space-y-4 lg:col-span-2">
            @if ($semesters->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="Belum ada semester tercatat"
                        description="Tambahkan semester menggunakan form di samping untuk mulai mencatat mata kuliah, jadwal, dan nilai."
                    />
                </x-ui.card>
            @else
                <div class="divide-y divide-line rounded-lg border border-line bg-surface">
                    @foreach ($semesters as $entry)
                        @php
                            $semester = $entry['model'];
                            $ips = $entry['ips'];
                        @endphp
                        <div x-data="{ editing: false }" class="p-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-semibold text-ink">{{ $semester->name }}</h3>
                                        <x-ui.badge :variant="$semester->is_active ? 'success' : ($semester->status === 'archived' ? 'neutral' : 'warning')">
                                            {{ $semester->statusLabel() }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-secondary">
                                        <span class="tabular-nums">{{ $semester->academic_year }}</span> &bull; {{ $semester->semesterTypeLabel() }}
                                        @if ($semester->start_date || $semester->end_date)
                                            &bull; <span class="tabular-nums">{{ \App\Support\Formatters::date($semester->start_date) }} s/d {{ \App\Support\Formatters::date($semester->end_date) }}</span>
                                        @endif
                                    </p>
                                    <div class="mt-2.5 flex flex-wrap gap-4 text-xs text-secondary">
                                        <span><strong class="font-medium tabular-nums text-ink">{{ $semester->courses_count }}</strong> Mata Kuliah</span>
                                        <span><strong class="font-medium tabular-nums text-ink">{{ (int) ($semester->courses_sum_credits ?? 0) }}</strong> SKS</span>
                                        <span>IPS: <strong class="font-medium tabular-nums text-ink">{{ $ips['ips'] !== null ? number_format($ips['ips'], 2) : '-' }}</strong></span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @unless ($semester->is_active)
                                        <form method="POST" action="{{ route('academic.semesters.activate', $semester) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex h-7 items-center rounded-md bg-accent px-2.5 text-xs font-medium text-white dark:text-[#111315] hover:bg-accent-hover">
                                                Aktifkan
                                            </button>
                                        </form>
                                    @endunless

                                    @if ($semester->status !== 'archived')
                                        <form method="POST" action="{{ route('academic.semesters.archive', $semester) }}" onsubmit="return confirm('Arsipkan semester ini? Data mata kuliah dan nilai tetap tersimpan.');">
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

                                    <form method="POST" action="{{ route('academic.semesters.destroy', $semester) }}" onsubmit="return confirm('Hapus semester beserta seluruh mata kuliah di dalamnya? Aksi ini permanen.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-danger hover:bg-danger-soft">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="editing" x-cloak class="mt-4 border-t border-line pt-4">
                                <form method="POST" action="{{ route('academic.semesters.update', $semester) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <x-input-label value="Nama Semester" />
                                        <x-text-input name="name" type="text" class="mt-1 block w-full" :value="$semester->name" required />
                                    </div>
                                    <div>
                                        <x-input-label value="Tahun Akademik" />
                                        <x-text-input name="academic_year" type="text" class="mt-1 block w-full" :value="$semester->academic_year" required />
                                    </div>
                                    <div>
                                        <x-input-label value="Tipe Semester" />
                                        <select name="semester_type" class="mt-1 block h-9 w-full">
                                            <option value="ganjil" @selected($semester->semester_type === 'ganjil')>Ganjil</option>
                                            <option value="genap" @selected($semester->semester_type === 'genap')>Genap</option>
                                            <option value="pendek" @selected($semester->semester_type === 'pendek')>Pendek / Antara</option>
                                        </select>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <x-input-label value="Mulai" />
                                            <x-text-input name="start_date" type="date" class="mt-1 block w-full" :value="$semester->start_date?->toDateString()" />
                                        </div>
                                        <div>
                                            <x-input-label value="Selesai" />
                                            <x-text-input name="end_date" type="date" class="mt-1 block w-full" :value="$semester->end_date?->toDateString()" />
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between pt-1 sm:col-span-2">
                                        <label class="inline-flex items-center gap-2 text-xs text-secondary">
                                            <input type="checkbox" name="is_active" value="1" class="rounded border-line bg-surface text-accent" @checked($semester->is_active)>
                                            <span>Semester aktif</span>
                                        </label>
                                        <div class="flex gap-2">
                                            <x-secondary-button type="button" @click="editing = false" class="h-8 text-xs">Batal</x-secondary-button>
                                            <x-primary-button class="h-8 text-xs">Simpan</x-primary-button>
                                        </div>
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
