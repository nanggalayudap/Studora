<x-app-layout title="Overview Akademik">
    <x-slot name="header">
        <x-ui.page-header
            title="Overview Akademik"
            subtitle="Ringkasan semester aktif, perolehan SKS, capaian IPS/IPK, dan riwayat antarsemester."
        >
            <x-slot name="actions">
                <a href="{{ route('academic.semesters') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    Kelola Semester
                </a>
                <a href="{{ route('academic.grades') }}" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                    Input Nilai Akademik
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card
            label="Semester Aktif"
            :value="$summary['active_semester']?->name ?? 'Belum diatur'"
            :hint="$summary['active_semester'] ? $summary['active_semester']->academic_year . ' • ' . $summary['active_semester']->semesterTypeLabel() : 'Tetapkan satu semester aktif'"
            :href="route('academic.semesters')"
            tone="indigo"
        />

        <x-ui.stat-card
            label="SKS Semester Aktif"
            :value="$summary['active_semester_credits'] . ' SKS'"
            :hint="$activeCourses->count() . ' mata kuliah terdaftar'"
            :href="route('academic.courses')"
            tone="amber"
        />

        <x-ui.stat-card
            label="IPS Semester Aktif"
            :value="$summary['active_semester_ips'] !== null ? number_format($summary['active_semester_ips'], 2) : '-'"
            hint="Dihitung hanya dari nilai Final"
            :href="route('academic.grades')"
            tone="emerald"
        />

        <x-ui.stat-card
            label="IPK Kumulatif"
            :value="$cumulative['ipk'] !== null ? number_format($cumulative['ipk'], 2) : '-'"
            :hint="$cumulative['counted_credits'] . ' SKS terhitung final'"
            :href="route('academic.gpa-target')"
            tone="indigo"
        />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Riwayat Semester</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Perkembangan SKS dan IPS per semester (hanya nilai Final).</p>
                    </div>
                    <a href="{{ route('academic.semesters') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Kelola &rarr;</a>
                </div>

                @if ($semesters->isEmpty())
                    <x-ui.empty-state
                        title="Belum ada data semester"
                        description="Mulai dengan menambahkan semester akademik pertama Anda."
                        actionLabel="Tambah Semester"
                        :actionHref="route('academic.semesters')"
                    />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="py-2.5 pr-4">Semester</th>
                                    <th class="py-2.5 px-3">Tahun</th>
                                    <th class="py-2.5 px-3">Status</th>
                                    <th class="py-2.5 px-3 text-right">MK</th>
                                    <th class="py-2.5 px-3 text-right">Total SKS</th>
                                    <th class="py-2.5 pl-3 text-right">IPS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                                @foreach ($semesters as $row)
                                    @php $sem = $row['semester']; @endphp
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-slate-900 dark:text-slate-100">
                                            <a href="{{ route('academic.courses', ['semester_id' => $sem->id]) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">
                                                {{ $sem->name }}
                                            </a>
                                        </td>
                                        <td class="py-3 px-3 text-slate-600 dark:text-slate-400">{{ $sem->academic_year }}</td>
                                        <td class="py-3 px-3">
                                            <x-ui.badge :variant="$sem->is_active ? 'success' : ($sem->status === 'archived' ? 'neutral' : 'warning')">
                                                {{ $sem->statusLabel() }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="py-3 px-3 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ $row['total_courses'] }}</td>
                                        <td class="py-3 px-3 text-right tabular-nums text-slate-700 dark:text-slate-300">{{ $row['total_credits'] }}</td>
                                        <td class="py-3 pl-3 text-right font-semibold tabular-nums text-slate-900 dark:text-white">
                                            {{ $row['ips'] !== null ? number_format($row['ips'], 2) : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Mata Kuliah Semester Aktif</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Daftar mata kuliah beserta status nilai dan jadwalnya.</p>
                    </div>
                    <a href="{{ route('academic.courses') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Lihat Semua &rarr;</a>
                </div>

                @if ($activeCourses->isEmpty())
                    <x-ui.empty-state
                        title="Belum ada mata kuliah pada semester aktif"
                        description="Tambahkan mata kuliah pada semester aktif untuk mengelola jadwal, nilai, dan tugas."
                        actionLabel="Kelola Mata Kuliah"
                        :actionHref="route('academic.courses')"
                    />
                @else
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($activeCourses as $course)
                            <div class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <a href="{{ route('academic.courses.show', $course) }}" class="font-medium text-slate-900 hover:text-indigo-600 dark:text-slate-100 dark:hover:text-indigo-400">
                                        @if ($course->code)
                                            <span class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $course->code }}</span> &bull;
                                        @endif
                                        {{ $course->name }}
                                    </a>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $course->credits }} SKS
                                        @if ($course->lecturer)
                                            &bull; {{ $course->lecturer }}
                                        @endif
                                        &bull; {{ $course->schedules->count() }} sesi jadwal
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($course->grade)
                                        <x-ui.badge :variant="$course->grade->isFinal() ? 'success' : 'warning'">
                                            {{ $course->grade->letter_grade ?? ($course->grade->grade_point !== null ? number_format($course->grade->grade_point, 2) : 'Draft') }}
                                            ({{ ucfirst($course->grade->status) }})
                                        </x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral">Belum ada nilai</x-ui.badge>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Akses Cepat Akademik</h2>
                <div class="mt-4 space-y-2 text-sm">
                    <a href="{{ route('academic.schedules') }}" class="flex items-center justify-between rounded-lg border border-slate-200/80 px-3.5 py-2.5 transition hover:border-indigo-300 dark:border-slate-800 dark:hover:border-indigo-700">
                        <span class="font-medium text-slate-800 dark:text-slate-200">Jadwal Kuliah Mingguan</span>
                        <span class="text-slate-400">&rarr;</span>
                    </a>
                    <a href="{{ route('academic.grades') }}" class="flex items-center justify-between rounded-lg border border-slate-200/80 px-3.5 py-2.5 transition hover:border-indigo-300 dark:border-slate-800 dark:hover:border-indigo-700">
                        <span class="font-medium text-slate-800 dark:text-slate-200">Nilai &amp; Skala Konversi</span>
                        <span class="text-slate-400">&rarr;</span>
                    </a>
                    <a href="{{ route('academic.gpa-target') }}" class="flex items-center justify-between rounded-lg border border-slate-200/80 px-3.5 py-2.5 transition hover:border-indigo-300 dark:border-slate-800 dark:hover:border-indigo-700">
                        <span class="font-medium text-slate-800 dark:text-slate-200">Target &amp; Simulasi IPK</span>
                        <span class="text-slate-400">&rarr;</span>
                    </a>
                    <a href="{{ route('tasks.index') }}" class="flex items-center justify-between rounded-lg border border-slate-200/80 px-3.5 py-2.5 transition hover:border-indigo-300 dark:border-slate-800 dark:hover:border-indigo-700">
                        <span class="font-medium text-slate-800 dark:text-slate-200">Tugas &amp; Deadline</span>
                        <span class="text-slate-400">&rarr;</span>
                    </a>
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Catatan Metode Perhitungan</h2>
                <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    IPS dan IPK dihitung secara deterministik oleh backend Laravel hanya dari mata kuliah yang memiliki nilai berstatus <strong>Final</strong> dan dicentang masuk perhitungan IPK. Nilai berstatus <strong>Draft</strong> tidak memengaruhi IPS/IPK, dan tidak ada pembulatan di tengah proses perhitungan.
                </p>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
