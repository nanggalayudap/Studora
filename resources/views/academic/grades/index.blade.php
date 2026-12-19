<x-app-layout title="Nilai Akademik & Skala Nilai">
    <x-slot name="header">
        <x-ui.page-header
            title="Nilai Akademik &amp; Skala Nilai"
            subtitle="Input nilai mata kuliah (draft/final), hitung IPS &amp; IPK deterministik, dan konfigurasi skala konversi."
        >
            <x-slot name="actions">
                <a href="{{ route('academic.gpa-target') }}" class="inline-flex h-8 items-center rounded-md bg-accent px-3 text-xs font-medium text-white dark:text-[#111315] hover:bg-accent-hover">
                    Target &amp; Simulasi IPK &rarr;
                </a>
            </x-slot>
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

    {{-- Ringkasan IPS / IPK --}}
    <div class="grid grid-cols-1 divide-y divide-line rounded-lg border border-line bg-surface sm:grid-cols-3 sm:divide-x sm:divide-y-0">
        <div class="p-4">
            <p class="text-xs font-medium text-secondary">IPS Semester Terpilih</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-ink">{{ $semesterIps['ips'] !== null ? number_format($semesterIps['ips'], 2) : '-' }}</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $semesterIps['counted_credits'] }} SKS final ({{ $semesterIps['final_courses_count'] }} MK)</p>
        </div>
        <div class="p-4">
            <p class="text-xs font-medium text-secondary">IPK Kumulatif</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-accent">{{ $cumulativeGpa['ipk'] !== null ? number_format($cumulativeGpa['ipk'], 2) : '-' }}</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $cumulativeGpa['counted_credits'] }} total SKS final</p>
        </div>
        <div class="p-4">
            <p class="text-xs font-medium text-secondary">Skala Nilai Default</p>
            <p class="mt-1 truncate text-base font-semibold text-ink">{{ $defaultScale?->name ?? 'Belum ada' }}</p>
            <p class="mt-0.5 text-xs text-muted">Konversi otomatis angka &rarr; huruf &amp; bobot</p>
        </div>
    </div>

    <x-ui.alert type="info">
        <strong class="font-semibold">Aturan Perhitungan:</strong> Hanya nilai berstatus <strong class="font-semibold">Final</strong> dengan opsi <em>Masuk IPK</em> aktif yang dihitung ke IPS &amp; IPK. Nilai berstatus <strong class="font-semibold">Draft</strong> diabaikan. Untuk mata kuliah mengulang, sistem tidak menggantikan nilai lama secara otomatis — nonaktifkan centang <em>Masuk IPK</em> pada nilai sebelumnya bila perlu.
    </x-ui.alert>

    {{-- Filter Semester & Tabel Input Nilai --}}
    <x-ui.card padding="p-0">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-ink">Daftar Nilai Mata Kuliah</h2>
                <p class="text-xs text-secondary">Masukkan nilai angka (konversi otomatis skala) atau isi huruf/bobot secara manual.</p>
            </div>
            <form method="GET" action="{{ route('academic.grades') }}">
                <select name="semester_id" onchange="this.form.submit()" class="h-9">
                    @foreach ($semesters as $sem)
                        <option value="{{ $sem->id }}" @selected($selectedSemester?->id === $sem->id)>
                            {{ $sem->name }} ({{ $sem->academic_year }}) {{ $sem->is_active ? '— Aktif' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="p-5">
            @if ($courses->isEmpty())
                <x-ui.empty-state
                    title="Belum ada mata kuliah pada semester ini"
                    description="Tambahkan mata kuliah terlebih dahulu agar dapat menginput nilai akademik."
                    actionLabel="Kelola Mata Kuliah"
                    :actionHref="route('academic.courses', ['semester_id' => $selectedSemester?->id])"
                />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead>
                            <tr class="text-left text-xs font-medium text-secondary">
                                <th class="pb-2.5 pr-3">Mata Kuliah</th>
                                <th class="px-2 pb-2.5 text-center">SKS</th>
                                <th class="px-2 pb-2.5">Skala</th>
                                <th class="px-2 pb-2.5">Angka</th>
                                <th class="px-2 pb-2.5">Huruf</th>
                                <th class="px-2 pb-2.5">Bobot</th>
                                <th class="px-2 pb-2.5">Status</th>
                                <th class="px-2 pb-2.5 text-center">Masuk IPK</th>
                                <th class="pb-2.5 pl-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($courses as $course)
                                @php $grade = $course->grade; @endphp
                                <tr class="hover:bg-subtle/30">
                                    <form method="POST" action="{{ route('academic.grades.upsert', $course) }}">
                                        @csrf
                                        @method('PUT')
                                        <td class="py-2.5 pr-3">
                                            <p class="font-medium text-ink">{{ $course->name }}</p>
                                            <p class="font-mono text-[11px] text-muted">{{ $course->code ?? '-' }}</p>
                                        </td>
                                        <td class="px-2 py-2.5 text-center tabular-nums font-medium text-ink">{{ $course->credits }}</td>
                                        <td class="px-2 py-2.5">
                                            <select name="grade_scale_id" class="h-8 w-40 text-xs">
                                                @foreach ($gradeScales as $scale)
                                                    <option value="{{ $scale->id }}" @selected(($grade?->grade_scale_id ?? $defaultScale?->id) === $scale->id)>{{ $scale->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-2 py-2.5">
                                            <input type="number" step="0.01" min="0" max="100" name="numeric_score" value="{{ $grade?->numeric_score }}" placeholder="0-100"
                                                   class="h-8 w-20 text-xs tabular-nums">
                                        </td>
                                        <td class="px-2 py-2.5">
                                            <input type="text" maxlength="10" name="letter_grade" value="{{ $grade?->letter_grade }}" placeholder="A / AB"
                                                   class="h-8 w-16 text-xs uppercase">
                                        </td>
                                        <td class="px-2 py-2.5">
                                            <input type="number" step="0.01" min="0" max="4" name="grade_point" value="{{ $grade?->grade_point }}" placeholder="auto"
                                                   class="h-8 w-20 text-xs tabular-nums">
                                        </td>
                                        <td class="px-2 py-2.5">
                                            <select name="status" class="h-8 text-xs">
                                                <option value="draft" @selected(($grade?->status ?? 'draft') === 'draft')>Draft</option>
                                                <option value="final" @selected($grade?->status === 'final')>Final</option>
                                            </select>
                                        </td>
                                        <td class="px-2 py-2.5 text-center">
                                            <input type="hidden" name="is_included_in_gpa" value="0">
                                            <input type="checkbox" name="is_included_in_gpa" value="1" class="rounded border-line bg-surface text-accent focus:ring-accent" @checked($grade?->is_included_in_gpa ?? true)>
                                        </td>
                                        <td class="py-2.5 pl-2 text-right">
                                            <x-primary-button class="h-8 px-3 text-xs">Simpan</x-primary-button>
                                        </td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </x-ui.card>

    {{-- Konfigurasi Skala Nilai --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card>
            <h2 class="text-sm font-semibold text-ink">Skala Nilai Tersedia</h2>
            <p class="mt-0.5 text-xs text-secondary">Pilih skala nilai default atau kelola skala konversi yang berbeda.</p>

            <div class="mt-4 divide-y divide-line rounded-md border border-line">
                @foreach ($gradeScales as $scale)
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <h3 class="text-xs font-semibold text-ink">{{ $scale->name }}</h3>
                                @if ($scale->is_default)
                                    <x-ui.badge variant="success">Default</x-ui.badge>
                                @endif
                            </div>
                            <div class="flex items-center gap-3">
                                @unless ($scale->is_default)
                                    <form method="POST" action="{{ route('academic.grade-scales.default', $scale) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-medium text-accent hover:underline">Jadikan Default</button>
                                    </form>
                                @endunless
                                @if ($gradeScales->count() > 1)
                                    <form method="POST" action="{{ route('academic.grade-scales.destroy', $scale) }}" onsubmit="return confirm('Hapus skala nilai ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-danger hover:underline">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            @foreach ($scale->items as $item)
                                <span class="inline-flex items-center gap-1 rounded border border-line bg-subtle/50 px-2 py-0.5 text-[11px] tabular-nums">
                                    <strong class="font-semibold text-ink">{{ $item->letter_grade }}</strong>
                                    <span class="text-secondary">{{ number_format($item->min_score, 0) }}–{{ number_format($item->max_score, 0) }}</span>
                                    <span class="font-mono text-accent">{{ number_format($item->grade_point, 2) }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card x-data="{
            rows: [
                { letter_grade: 'A', min_score: 85, max_score: 100, grade_point: 4.00 },
                { letter_grade: 'B', min_score: 70, max_score: 84.99, grade_point: 3.00 },
                { letter_grade: 'C', min_score: 55, max_score: 69.99, grade_point: 2.00 },
                { letter_grade: 'D', min_score: 40, max_score: 54.99, grade_point: 1.00 },
                { letter_grade: 'E', min_score: 0, max_score: 39.99, grade_point: 0.00 }
            ],
            addRow() { this.rows.push({ letter_grade: '', min_score: 0, max_score: 0, grade_point: 0 }); },
            removeRow(i) { if (this.rows.length > 1) this.rows.splice(i, 1); }
        }">
            <h2 class="text-sm font-semibold text-ink">Buat Skala Nilai Baru</h2>
            <form method="POST" action="{{ route('academic.grade-scales.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <x-input-label for="scale_name" value="Nama Skala Nilai" />
                    <x-text-input id="scale_name" name="name" type="text" class="mt-1 block w-full" required placeholder="Skala Kampus 2026 (Plus/Minus)" />
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-secondary">Rentang Huruf &amp; Bobot</span>
                        <button type="button" @click="addRow()" class="text-xs font-medium text-accent hover:underline">+ Tambah Baris</button>
                    </div>
                    <template x-for="(row, idx) in rows" :key="idx">
                        <div class="grid grid-cols-12 items-center gap-2">
                            <input type="text" :name="`items[${idx}][letter_grade]`" x-model="row.letter_grade" placeholder="Huruf" class="col-span-3 h-8 text-xs" required>
                            <input type="number" step="0.01" :name="`items[${idx}][min_score]`" x-model="row.min_score" placeholder="Min" class="col-span-3 h-8 text-xs tabular-nums" required>
                            <input type="number" step="0.01" :name="`items[${idx}][max_score]`" x-model="row.max_score" placeholder="Max" class="col-span-3 h-8 text-xs tabular-nums" required>
                            <input type="number" step="0.01" :name="`items[${idx}][grade_point]`" x-model="row.grade_point" placeholder="Bobot" class="col-span-2 h-8 text-xs tabular-nums" required>
                            <button type="button" @click="removeRow(idx)" class="col-span-1 text-center text-xs text-danger hover:underline">&times;</button>
                        </div>
                    </template>
                </div>

                <label class="flex items-center gap-2 text-xs text-secondary">
                    <input type="checkbox" name="is_default" value="1" class="rounded border-line bg-surface text-accent">
                    <span>Jadikan skala default baru</span>
                </label>

                <x-primary-button class="w-full">Simpan Skala Nilai</x-primary-button>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
