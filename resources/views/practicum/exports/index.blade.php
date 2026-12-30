<x-app-layout title="Export Laporan Praktikum">
    <x-slot name="header">
        <x-ui.page-header
            title="Export Laporan Asisten Praktikum"
            subtitle="Unduh rekap praktikum terfilter langsung dalam format Excel (.xlsx), CSV (.csv), dan PDF (.pdf)."
        />
    </x-slot>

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
        {{-- Filter & Download Controls --}}
        <x-ui.card>
            <h2 class="text-sm font-semibold text-ink">Filter &amp; Jenis Laporan</h2>
            <p class="mt-0.5 text-xs text-secondary">Data export mengikuti ruang lingkup kelas dan filter yang dipilih.</p>

            @if ($classes->isEmpty())
                <div class="mt-4">
                    <x-ui.empty-state
                        title="Belum ada kelas praktikum"
                        description="Buat kelas praktikum terlebih dahulu sebelum melakukan export laporan."
                        actionLabel="Kelola Kelas"
                        :actionHref="route('practicum.classes')"
                    />
                </div>
            @else
                <form method="GET" action="{{ route('practicum.exports') }}" class="mt-4 space-y-3.5">
                    <div>
                        <x-input-label for="period_id" value="Periode" />
                        <select id="period_id" name="period_id" onchange="this.form.submit()" class="mt-1 block h-9 w-full">
                            <option value="">Semua Periode</option>
                            @foreach ($periods as $p)
                                <option value="{{ $p->id }}" @selected($selectedPeriodId === $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="class_id" value="Kelas Praktikum" />
                        <select id="class_id" name="class_id" onchange="this.form.submit()" class="mt-1 block h-9 w-full">
                            @foreach ($classes as $cls)
                                <option value="{{ $cls->id }}" @selected($selectedClass?->id === $cls->id)>
                                    {{ $cls->name }} — {{ $cls->subject->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="report_type" value="Jenis Laporan" />
                        <select id="report_type" name="report_type" onchange="this.form.submit()" class="mt-1 block h-9 w-full">
                            @foreach ($reportTypes as $rKey => $rLabel)
                                <option value="{{ $rKey }}" @selected($filters['report_type'] === $rKey)>{{ $rLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="module_id" value="Modul" />
                            <select id="module_id" name="module_id" class="mt-1 block h-9 w-full text-xs">
                                <option value="">Semua Modul</option>
                                @foreach ($modules as $mod)
                                    <option value="{{ $mod->id }}" @selected($filters['module_id'] === $mod->id)>M{{ $mod->module_number }}: {{ $mod->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="assessment_type" value="Jenis Penilaian" />
                            <select id="assessment_type" name="assessment_type" class="mt-1 block h-9 w-full text-xs">
                                <option value="">Semua Jenis</option>
                                @foreach ($assessmentTypes as $tKey => $tLabel)
                                    <option value="{{ $tKey }}" @selected($filters['assessment_type'] === $tKey)>{{ $tLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="completion_status" value="Kelengkapan" />
                            <select id="completion_status" name="completion_status" class="mt-1 block h-9 w-full text-xs">
                                <option value="all" @selected($filters['completion_status'] === 'all')>Semua</option>
                                <option value="complete" @selected($filters['completion_status'] === 'complete')>Lengkap Saja</option>
                                <option value="incomplete" @selected($filters['completion_status'] === 'incomplete')>Belum Lengkap</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="score_type" value="Sumber Nilai Akhir" />
                            <select id="score_type" name="score_type" class="mt-1 block h-9 w-full text-xs">
                                <option value="original" @selected($filters['score_type'] === 'original')>Nilai Asli</option>
                                <option value="adjusted" @selected($filters['score_type'] === 'adjusted')>Hasil Penyesuaian</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-secondary">
                        <input type="hidden" name="include_letter" value="0">
                        <input type="checkbox" name="include_letter" value="1" class="rounded border-line bg-surface text-accent" @checked($filters['include_letter'])>
                        <span>Sertakan konversi nilai huruf (jika tersedia)</span>
                    </label>

                    <x-secondary-button type="submit" class="w-full">Perbarui Pratinjau</x-secondary-button>
                </form>

                @if ($selectedClass)
                    <div class="mt-5 border-t border-line pt-4">
                        <p class="mb-2.5 text-xs font-medium text-secondary">Unduh Sekarang:</p>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['xlsx' => 'XLSX', 'csv' => 'CSV', 'pdf' => 'PDF'] as $fmt => $fmtLabel)
                                <a href="{{ route('practicum.exports.download', [
                                    'class_id' => $selectedClass->id,
                                    'report_type' => $filters['report_type'],
                                    'format' => $fmt,
                                    'module_id' => $filters['module_id'],
                                    'assessment_type' => $filters['assessment_type'],
                                    'completion_status' => $filters['completion_status'],
                                    'score_type' => $filters['score_type'],
                                    'include_letter' => $filters['include_letter'] ? 1 : 0,
                                ]) }}" class="inline-flex h-9 items-center justify-center rounded-md bg-accent px-3 text-xs font-medium text-white dark:text-[#111315] transition-colors hover:bg-accent-hover">
                                    {{ $fmtLabel }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </x-ui.card>

        {{-- Pratinjau Tabel Export --}}
        <div class="lg:col-span-2">
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">{{ $preview['title'] ?? 'Pratinjau Laporan' }}</h2>
                        @if ($preview)
                            <p class="text-xs text-secondary">{{ $preview['subtitle'] }}</p>
                        @endif
                    </div>
                    @if ($preview)
                        <span class="text-xs tabular-nums text-secondary">{{ count($preview['rows']) }} baris</span>
                    @endif
                </div>

                <div class="p-5">
                    @if (! $preview || empty($preview['rows']))
                        <x-ui.empty-state
                            title="Tidak ada baris data untuk filter ini"
                            description="Coba ubah filter laporan, kelas, atau kelengkapan untuk melihat data."
                        />
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-xs">
                                <thead>
                                    <tr class="text-left font-medium text-secondary">
                                        @foreach ($preview['headers'] as $header)
                                            <th class="whitespace-nowrap pb-2.5 pr-4">{{ $header }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach (array_slice($preview['rows'], 0, 50) as $row)
                                        <tr class="hover:bg-subtle/40">
                                            @foreach ($row as $cell)
                                                <td class="whitespace-nowrap py-2 pr-4 tabular-nums text-ink">{{ $cell }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if (count($preview['rows']) > 50)
                            <p class="mt-3 text-[11px] text-muted">Menampilkan 50 baris pertama dari total {{ count($preview['rows']) }} baris. Seluruh baris akan disertakan saat diunduh.</p>
                        @endif
                    @endif
                </div>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
