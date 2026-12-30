<x-app-layout title="Modul & Komponen Penilaian">
    <x-slot name="header">
        <x-ui.page-header
            title="Modul &amp; Komponen Penilaian"
            subtitle="Susun modul praktikum dan komponen assessment secara dinamis per kelas."
        >
            @if ($selectedClass)
                <x-slot name="actions">
                    <a href="{{ route('practicum.scores', ['class_id' => $selectedClass->id]) }}" class="inline-flex h-8 items-center rounded-md bg-accent px-3 text-xs font-medium text-white dark:text-[#111315] hover:bg-accent-hover">
                        Input Nilai Kelas Ini &rarr;
                    </a>
                </x-slot>
            @endif
        </x-ui.page-header>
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

    <x-ui.card padding="p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('practicum.modules') }}" class="flex flex-1 items-center gap-3">
                <label for="class_id" class="text-xs font-medium text-secondary">Pilih Kelas:</label>
                <select id="class_id" name="class_id" onchange="this.form.submit()" class="h-9 max-w-md flex-1">
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClass?->id === $cls->id)>
                            {{ $cls->name }} — {{ $cls->subject->name }} ({{ $cls->subject->period->name }})
                        </option>
                    @endforeach
                </select>
            </form>

            @if ($selectedClass && $otherClasses->isNotEmpty())
                <form method="POST" action="{{ route('practicum.classes.copy-structure', $selectedClass) }}" class="flex items-center gap-2" onsubmit="return confirm('Salin seluruh modul & assessment dari kelas yang dipilih ke kelas ini?');">
                    @csrf
                    <select name="source_class_id" required class="h-8 text-xs">
                        <option value="">Salin struktur dari kelas...</option>
                        @foreach ($otherClasses as $other)
                            <option value="{{ $other->id }}">{{ $other->name }} ({{ $other->subject->name }})</option>
                        @endforeach
                    </select>
                    <x-secondary-button type="submit" class="h-8 text-xs">Salin</x-secondary-button>
                </form>
            @endif
        </div>
    </x-ui.card>

    @if (! $selectedClass)
        <x-ui.card>
            <x-ui.empty-state
                title="Belum ada kelas praktikum"
                description="Buat kelas praktikum terlebih dahulu sebelum mengatur modul dan assessment."
                actionLabel="Kelola Kelas"
                :actionHref="route('practicum.classes')"
            />
        </x-ui.card>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Kolom Modul Dinamis --}}
            <div class="space-y-4">
                <x-ui.card>
                    <h2 class="text-sm font-semibold text-ink">Tambah Modul Praktikum</h2>
                    <form method="POST" action="{{ route('practicum.modules.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="practicum_class_id" value="{{ $selectedClass->id }}">
                        <input type="hidden" name="status" value="active">

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <x-input-label for="module_number" value="No. Modul" />
                                <x-text-input id="module_number" name="module_number" type="number" min="1" class="mt-1 block w-full tabular-nums" :value="old('module_number', $selectedClass->modules->count() + 1)" required />
                            </div>
                            <div class="col-span-2">
                                <x-input-label for="module_name" value="Nama Modul" />
                                <x-text-input id="module_name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="Pengenalan Array & Pointer" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="scheduled_at" value="Tanggal Pelaksanaan" />
                                <x-text-input id="scheduled_at" name="scheduled_at" type="date" class="mt-1 block w-full" :value="old('scheduled_at')" />
                            </div>
                            <div>
                                <x-input-label for="module_desc" value="Deskripsi (Opsional)" />
                                <x-text-input id="module_desc" name="description" type="text" class="mt-1 block w-full" :value="old('description')" />
                            </div>
                        </div>

                        <x-primary-button class="w-full">Tambah Modul</x-primary-button>
                    </form>
                </x-ui.card>

                <x-ui.card padding="p-0">
                    <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                        <h3 class="text-sm font-semibold text-ink">Daftar Modul ({{ $selectedClass->modules->count() }})</h3>
                    </div>

                    <div class="p-5">
                        @if ($selectedClass->modules->isEmpty())
                            <x-ui.empty-state
                                title="Belum ada modul"
                                description="Tambahkan modul praktikum secara dinamis menggunakan form di atas."
                            />
                        @else
                            <div class="divide-y divide-line">
                                @foreach ($selectedClass->modules as $module)
                                    <div x-data="{ editing: false }" class="py-3 first:pt-0 last:pb-0">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-mono text-xs font-semibold tabular-nums text-accent">M{{ $module->module_number }}</span>
                                                    <span class="text-sm font-medium text-ink">{{ $module->name }}</span>
                                                    @if ($module->status === 'archived')
                                                        <x-ui.badge variant="neutral">Arsip</x-ui.badge>
                                                    @endif
                                                </div>
                                                @if ($module->scheduled_at || $module->description)
                                                    <p class="mt-0.5 text-xs text-secondary">
                                                        @if ($module->scheduled_at) {{ \App\Support\Formatters::date($module->scheduled_at) }} @endif
                                                        @if ($module->scheduled_at && $module->description) &bull; @endif
                                                        {{ $module->description }}
                                                    </p>
                                                @endif
                                            </div>

                                            <div class="flex items-center gap-1">
                                                <form method="POST" action="{{ route('practicum.modules.move', $module) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="direction" value="up">
                                                    <button type="submit" title="Geser naik" class="rounded px-1.5 py-1 text-xs text-secondary hover:bg-subtle hover:text-ink">&uarr;</button>
                                                </form>
                                                <form method="POST" action="{{ route('practicum.modules.move', $module) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="direction" value="down">
                                                    <button type="submit" title="Geser turun" class="rounded px-1.5 py-1 text-xs text-secondary hover:bg-subtle hover:text-ink">&darr;</button>
                                                </form>
                                                <button type="button" @click="editing = !editing" class="rounded px-2 py-1 text-xs text-secondary hover:bg-subtle hover:text-ink">Edit</button>
                                                <form method="POST" action="{{ route('practicum.modules.destroy', $module) }}" onsubmit="return confirm('Hapus modul ini? Assessment terkait akan tetap ada sebagai assessment umum.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded px-2 py-1 text-xs text-danger hover:bg-danger-soft">Hapus</button>
                                                </form>
                                            </div>
                                        </div>

                                        <div x-show="editing" x-cloak class="mt-3 border-t border-line pt-3">
                                            <form method="POST" action="{{ route('practicum.modules.update', $module) }}" class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="practicum_class_id" value="{{ $selectedClass->id }}">
                                                <x-text-input name="module_number" type="number" min="1" class="text-xs tabular-nums" :value="$module->module_number" required />
                                                <x-text-input name="name" type="text" class="sm:col-span-2 text-xs" :value="$module->name" required />
                                                <x-text-input name="scheduled_at" type="date" class="text-xs" :value="$module->scheduled_at?->toDateString()" />
                                                <select name="status" class="h-9 text-xs">
                                                    <option value="active" @selected($module->status === 'active')>Aktif</option>
                                                    <option value="archived" @selected($module->status === 'archived')>Arsip</option>
                                                </select>
                                                <div class="flex justify-end gap-2">
                                                    <x-primary-button class="h-9 text-xs">Simpan</x-primary-button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            </div>

            {{-- Kolom Assessment Dinamis --}}
            <div class="space-y-4">
                <x-ui.card>
                    <h2 class="text-sm font-semibold text-ink">Tambah Komponen Assessment</h2>
                    <form method="POST" action="{{ route('practicum.assessments.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="practicum_class_id" value="{{ $selectedClass->id }}">
                        <input type="hidden" name="status" value="active">

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="assessment_type" value="Jenis Penilaian" />
                                <select id="assessment_type" name="assessment_type" required class="mt-1 block h-9 w-full">
                                    @foreach ($assessmentTypes as $tKey => $tLabel)
                                        <option value="{{ $tKey }}" @selected(old('assessment_type') === $tKey)>{{ $tLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="module_id" value="Modul Terkait (Opsional)" />
                                <select id="module_id" name="module_id" class="mt-1 block h-9 w-full">
                                    <option value="">Berdiri sendiri (Non-modul)</option>
                                    @foreach ($selectedClass->modules as $mod)
                                        <option value="{{ $mod->id }}" @selected((int) old('module_id') === $mod->id)>
                                            M{{ $mod->module_number }} — {{ $mod->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <x-input-label for="assessment_name" value="Nama Assessment" />
                                <x-text-input id="assessment_name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="Pretest Modul 1" />
                            </div>
                            <div>
                                <x-input-label for="max_score" value="Nilai Maks" />
                                <x-text-input id="max_score" name="max_score" type="number" step="0.01" min="1" max="1000" class="mt-1 block w-full tabular-nums" :value="old('max_score', $defaultMaxScore)" required />
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-5 pt-1 text-xs text-secondary">
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="included_in_final" value="1" class="rounded border-line bg-surface text-accent" checked>
                                <span>Ikut perhitungan nilai akhir</span>
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="is_required" value="1" class="rounded border-line bg-surface text-accent">
                                <span>Komponen wajib</span>
                            </label>
                        </div>

                        <x-primary-button class="w-full">Tambah Assessment</x-primary-button>
                    </form>
                </x-ui.card>

                <x-ui.card padding="p-0">
                    <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                        <h3 class="text-sm font-semibold text-ink">Daftar Assessment ({{ $selectedClass->assessments->count() }})</h3>
                    </div>

                    <div class="p-5">
                        @if ($selectedClass->assessments->isEmpty())
                            <x-ui.empty-state
                                title="Belum ada assessment"
                                description="Tambahkan komponen penilaian dinamis seperti Pretest, Posttest, Tugas, UTS, atau UAS."
                            />
                        @else
                            <div class="divide-y divide-line">
                                @foreach ($selectedClass->assessments as $assessment)
                                    <div x-data="{ editing: false }" class="py-3 first:pt-0 last:pb-0">
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-sm font-medium text-ink">{{ $assessment->name }}</span>
                                                    <x-ui.badge variant="neutral">{{ $assessment->typeLabel() }}</x-ui.badge>
                                                    @if ($assessment->is_required)
                                                        <x-ui.badge variant="warning">Wajib</x-ui.badge>
                                                    @endif
                                                </div>
                                                <p class="mt-0.5 text-xs text-secondary">
                                                    Maks: <span class="tabular-nums">{{ number_format($assessment->max_score, 0) }}</span>
                                                    @if ($assessment->module) &bull; Modul {{ $assessment->module->module_number }} @endif
                                                    &bull; {{ $assessment->included_in_final ? 'Masuk nilai akhir' : 'Tidak masuk nilai akhir' }}
                                                </p>
                                            </div>

                                            <div class="flex items-center gap-1">
                                                <button type="button" @click="editing = !editing" class="rounded px-2 py-1 text-xs text-secondary hover:bg-subtle hover:text-ink">Edit</button>
                                                <form method="POST" action="{{ route('practicum.assessments.destroy', $assessment) }}" onsubmit="return confirm('Hapus assessment beserta nilai yang sudah diinput pada komponen ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded px-2 py-1 text-xs text-danger hover:bg-danger-soft">Hapus</button>
                                                </form>
                                            </div>
                                        </div>

                                        <div x-show="editing" x-cloak class="mt-3 border-t border-line pt-3">
                                            <form method="POST" action="{{ route('practicum.assessments.update', $assessment) }}" class="space-y-2 text-xs">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="practicum_class_id" value="{{ $selectedClass->id }}">
                                                <div class="grid grid-cols-3 gap-2">
                                                    <input type="text" name="name" value="{{ $assessment->name }}" class="col-span-2 h-8 text-xs" required>
                                                    <input type="number" step="0.01" min="1" max="1000" name="max_score" value="{{ $assessment->max_score }}" class="h-8 text-xs tabular-nums" required>
                                                </div>
                                                <div class="grid grid-cols-3 gap-2">
                                                    <select name="assessment_type" class="h-8 text-xs">
                                                        @foreach ($assessmentTypes as $tKey => $tLabel)
                                                            <option value="{{ $tKey }}" @selected($assessment->assessment_type === $tKey)>{{ $tLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="module_id" class="h-8 text-xs">
                                                        <option value="">Non-modul</option>
                                                        @foreach ($selectedClass->modules as $mod)
                                                            <option value="{{ $mod->id }}" @selected($assessment->module_id === $mod->id)>M{{ $mod->module_number }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="status" class="h-8 text-xs">
                                                        <option value="active" @selected($assessment->status === 'active')>Aktif</option>
                                                        <option value="archived" @selected($assessment->status === 'archived')>Arsip</option>
                                                    </select>
                                                </div>
                                                <div class="flex items-center justify-between pt-1">
                                                    <div class="flex gap-3 text-[11px] text-secondary">
                                                        <label class="inline-flex items-center gap-1">
                                                            <input type="checkbox" name="included_in_final" value="1" class="rounded border-line text-accent" @checked($assessment->included_in_final)>
                                                            <span>Nilai akhir</span>
                                                        </label>
                                                        <label class="inline-flex items-center gap-1">
                                                            <input type="checkbox" name="is_required" value="1" class="rounded border-line text-accent" @checked($assessment->is_required)>
                                                            <span>Wajib</span>
                                                        </label>
                                                    </div>
                                                    <x-primary-button class="h-7 px-2.5 text-xs">Simpan</x-primary-button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            </div>
        </div>
    @endif
</x-app-layout>
