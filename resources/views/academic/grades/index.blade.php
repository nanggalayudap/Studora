<x-app-layout title="Nilai Akademik & Skala Nilai">
    <x-slot name="header">
        <x-ui.page-header
            title="Nilai Akademik &amp; Skala Nilai"
            subtitle="Input nilai mata kuliah (draft/final), hitung IPS &amp; IPK deterministik, dan konfigurasi skala konversi nilai."
        >
            <x-slot name="actions">
                <a href="{{ route('academic.gpa-target') }}" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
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
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card
            label="IPS Semester Terpilih"
            :value="$semesterIps['ips'] !== null ? number_format($semesterIps['ips'], 2) : '-'"
            :hint="$semesterIps['counted_credits'] . ' SKS final (' . $semesterIps['final_courses_count'] . ' MK)'"
            tone="emerald"
        />
        <x-ui.stat-card
            label="IPK Kumulatif"
            :value="$cumulativeGpa['ipk'] !== null ? number_format($cumulativeGpa['ipk'], 2) : '-'"
            :hint="$cumulativeGpa['counted_credits'] . ' total SKS final'"
            tone="indigo"
        />
        <x-ui.stat-card
            label="Skala Nilai Default"
            :value="$defaultScale?->name ?? 'Belum ada'"
            hint="Konversi otomatis angka -> huruf & bobot"
            tone="amber"
        />
    </div>

    <x-ui.alert type="info">
        <strong>Aturan Perhitungan:</strong> Hanya nilai berstatus <strong>Final</strong> dengan opsi <em>Masuk IPK</em> aktif yang dihitung ke IPS &amp; IPK. Nilai berstatus <strong>Draft</strong> diabaikan. Untuk mata kuliah mengulang, sistem tidak menggantikan nilai lama secara diam-diam — nonaktifkan centang <em>Masuk IPK</em> pada nilai lama secara manual bila perlu.
    </x-ui.alert>

    {{-- Filter Semester & Tabel Input Nilai --}}
    <x-ui.card>
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Daftar Nilai Mata Kuliah</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Masukkan nilai angka (otomatis dikonversi skala) atau pilih huruf/bobot secara manual.</p>
            </div>
            <form method="GET" action="{{ route('academic.grades') }}">
                <select name="semester_id" onchange="this.form.submit()" class="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                    @foreach ($semesters as $sem)
                        <option value="{{ $sem->id }}" @selected($selectedSemester?->id === $sem->id)>
                            {{ $sem->name }} ({{ $sem->academic_year }}) {{ $sem->is_active ? '— Aktif' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($courses->isEmpty())
            <x-ui.empty-state
                title="Belum ada mata kuliah pada semester ini"
                description="Tambahkan mata kuliah terlebih dahulu agar dapat menginput nilai akademik."
                actionLabel="Kelola Mata Kuliah"
                :actionHref="route('academic.courses', ['semester_id' => $selectedSemester?->id])"
            />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-2.5 pr-3">Mata Kuliah</th>
                            <th class="py-2.5 px-2 text-center">SKS</th>
                            <th class="py-2.5 px-2">Skala</th>
                            <th class="py-2.5 px-2">Nilai Angka</th>
                            <th class="py-2.5 px-2">Huruf</th>
                            <th class="py-2.5 px-2">Bobot</th>
                            <th class="py-2.5 px-2">Status</th>
                            <th class="py-2.5 px-2 text-center">Masuk IPK</th>
                            <th class="py-2.5 pl-2 text-right">Simpan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($courses as $course)
                            @php $grade = $course->grade; @endphp
                            <tr>
                                <form method="POST" action="{{ route('academic.grades.upsert', $course) }}">
                                    @csrf
                                    @method('PUT')
                                    <td class="py-3 pr-3">
                                        <p class="font-semibold text-slate-900 dark:text-white">{{ $course->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $course->code ?? '-' }}</p>
                                    </td>
                                    <td class="py-3 px-2 text-center tabular-nums font-medium">{{ $course->credits }}</td>
                                    <td class="py-3 px-2">
                                        <select name="grade_scale_id" class="w-40 rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                                            @foreach ($gradeScales as $scale)
                                                <option value="{{ $scale->id }}" @selected(($grade?->grade_scale_id ?? $defaultScale?->id) === $scale->id)>{{ $scale->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-3 px-2">
                                        <input type="number" step="0.01" min="0" max="100" name="numeric_score" value="{{ $grade?->numeric_score }}" placeholder="0-100"
                                               class="w-24 rounded-lg border-slate-300 text-xs tabular-nums dark:border-slate-700 dark:bg-slate-950">
                                    </td>
                                    <td class="py-3 px-2">
                                        <input type="text" maxlength="10" name="letter_grade" value="{{ $grade?->letter_grade }}" placeholder="A / AB"
                                               class="w-20 rounded-lg border-slate-300 text-xs uppercase dark:border-slate-700 dark:bg-slate-950">
                                    </td>
                                    <td class="py-3 px-2">
                                        <input type="number" step="0.01" min="0" max="4" name="grade_point" value="{{ $grade?->grade_point }}" placeholder="auto"
                                               class="w-20 rounded-lg border-slate-300 text-xs tabular-nums dark:border-slate-700 dark:bg-slate-950">
                                    </td>
                                    <td class="py-3 px-2">
                                        <select name="status" class="rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                                            <option value="draft" @selected(($grade?->status ?? 'draft') === 'draft')>Draft</option>
                                            <option value="final" @selected($grade?->status === 'final')>Final</option>
                                        </select>
                                    </td>
                                    <td class="py-3 px-2 text-center">
                                        <input type="hidden" name="is_included_in_gpa" value="0">
                                        <input type="checkbox" name="is_included_in_gpa" value="1" class="rounded border-slate-300 text-indigo-600" @checked($grade?->is_included_in_gpa ?? true)>
                                    </td>
                                    <td class="py-3 pl-2 text-right">
                                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                                            Simpan
                                        </button>
                                    </td>
                                </form>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    {{-- Konfigurasi Skala Nilai --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Skala Nilai Tersedia</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pilih skala nilai default atau kelola skala yang berbeda per kebutuhan.</p>

            <div class="mt-4 space-y-4">
                @foreach ($gradeScales as $scale)
                    <div class="rounded-xl border border-slate-200/80 p-4 dark:border-slate-800">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $scale->name }}</h3>
                                @if ($scale->is_default)
                                    <x-ui.badge variant="success">Default</x-ui.badge>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                @unless ($scale->is_default)
                                    <form method="POST" action="{{ route('academic.grade-scales.default', $scale) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Jadikan Default</button>
                                    </form>
                                @endunless
                                @if ($gradeScales->count() > 1)
                                    <form method="POST" action="{{ route('academic.grade-scales.destroy', $scale) }}" onsubmit="return confirm('Hapus skala nilai ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-600 hover:underline dark:text-rose-400">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($scale->items as $item)
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-1 text-xs dark:bg-slate-800">
                                    <strong>{{ $item->letter_grade }}</strong>
                                    <span class="text-slate-500">({{ number_format($item->min_score, 0) }}–{{ number_format($item->max_score, 0) }})</span>
                                    <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ number_format($item->grade_point, 2) }}</span>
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
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Buat Skala Nilai Baru</h2>
            <form method="POST" action="{{ route('academic.grade-scales.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <x-input-label for="scale_name" value="Nama Skala Nilai" />
                    <x-text-input id="scale_name" name="name" type="text" class="mt-1 block w-full" required placeholder="Skala Kampus 2026 (Plus/Minus)" />
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Rentang Huruf &amp; Bobot</span>
                        <button type="button" @click="addRow()" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">+ Tambah Baris</button>
                    </div>
                    <template x-for="(row, idx) in rows" :key="idx">
                        <div class="grid grid-cols-12 items-center gap-2">
                            <input type="text" :name="`items[${idx}][letter_grade]`" x-model="row.letter_grade" placeholder="Huruf" class="col-span-3 rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950" required>
                            <input type="number" step="0.01" :name="`items[${idx}][min_score]`" x-model="row.min_score" placeholder="Min" class="col-span-3 rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950" required>
                            <input type="number" step="0.01" :name="`items[${idx}][max_score]`" x-model="row.max_score" placeholder="Max" class="col-span-3 rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950" required>
                            <input type="number" step="0.01" :name="`items[${idx}][grade_point]`" x-model="row.grade_point" placeholder="Bobot" class="col-span-2 rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950" required>
                            <button type="button" @click="removeRow(idx)" class="col-span-1 text-center text-xs text-rose-500">&times;</button>
                        </div>
                    </template>
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                    <input type="checkbox" name="is_default" value="1" class="rounded border-slate-300 text-indigo-600">
                    <span>Jadikan skala default baru</span>
                </label>

                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 dark:bg-indigo-600 dark:hover:bg-indigo-500">
                    Simpan Skala Nilai
                </button>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
