<x-app-layout title="Overview Akademik">
    <x-slot name="header">
        <x-ui.page-header
            title="Overview Akademik"
            subtitle="Ringkasan semester aktif, perolehan SKS, capaian IPS/IPK, dan riwayat antarsemester."
        >
            <x-slot name="actions">
                <a href="{{ route('academic.semesters') }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    Kelola Semester
                </a>
                <a href="{{ route('academic.grades') }}" class="inline-flex h-8 items-center rounded-md bg-accent px-3 text-xs font-medium text-white dark:text-[#111315] transition-colors hover:bg-accent-hover">
                    Input Nilai Akademik
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    {{-- Metric Strip --}}
    <div class="grid grid-cols-1 divide-y divide-line rounded-lg border border-line bg-surface sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
        <a href="{{ route('academic.semesters') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">Semester Aktif</p>
            <p class="mt-1 truncate text-base font-semibold text-ink">{{ $summary['active_semester']?->name ?? 'Belum diatur' }}</p>
            <p class="mt-0.5 text-xs text-muted">
                {{ $summary['active_semester'] ? $summary['active_semester']->academic_year . ' • ' . $summary['active_semester']->semesterTypeLabel() : 'Tetapkan satu semester aktif' }}
            </p>
        </a>

        <a href="{{ route('academic.courses') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">SKS Semester Aktif</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $summary['active_semester_credits'] }} SKS</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $activeCourses->count() }} mata kuliah terdaftar</p>
        </a>

        <a href="{{ route('academic.grades') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">IPS Semester Aktif</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $summary['active_semester_ips'] !== null ? number_format($summary['active_semester_ips'], 2) : '-' }}</p>
            <p class="mt-0.5 text-xs text-muted">Hanya nilai Final</p>
        </a>

        <a href="{{ route('academic.gpa-target') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">IPK Kumulatif</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-accent">{{ $cumulative['ipk'] !== null ? number_format($cumulative['ipk'], 2) : '-' }}</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $cumulative['counted_credits'] }} SKS terhitung final</p>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">Riwayat Semester</h2>
                        <p class="text-xs text-secondary">Perkembangan SKS dan IPS per semester (hanya nilai Final).</p>
                    </div>
                    <a href="{{ route('academic.semesters') }}" class="text-xs font-medium text-accent hover:underline">Kelola &rarr;</a>
                </div>

                <div class="p-5">
                    @if ($semesters->isEmpty())
                        <x-ui.empty-state
                            title="Belum ada data semester"
                            description="Mulai dengan menambahkan semester akademik pertama Anda."
                            actionLabel="Tambah Semester"
                            :actionHref="route('academic.semesters')"
                        />
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-sm">
                                <thead>
                                    <tr class="text-left text-xs font-medium text-secondary">
                                        <th class="pb-2.5 pr-4">Semester</th>
                                        <th class="px-3 pb-2.5">Tahun</th>
                                        <th class="px-3 pb-2.5">Status</th>
                                        <th class="px-3 pb-2.5 text-right">MK</th>
                                        <th class="px-3 pb-2.5 text-right">SKS</th>
                                        <th class="pb-2.5 pl-3 text-right">IPS</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($semesters as $row)
                                        @php $sem = $row['semester']; @endphp
                                        <tr class="hover:bg-subtle/40">
                                            <td class="py-2.5 pr-4 font-medium text-ink">
                                                <a href="{{ route('academic.courses', ['semester_id' => $sem->id]) }}" class="hover:text-accent hover:underline">
                                                    {{ $sem->name }}
                                                </a>
                                            </td>
                                            <td class="px-3 py-2.5 tabular-nums text-secondary">{{ $sem->academic_year }}</td>
                                            <td class="px-3 py-2.5">
                                                <x-ui.badge :variant="$sem->is_active ? 'success' : ($sem->status === 'archived' ? 'neutral' : 'warning')">
                                                    {{ $sem->statusLabel() }}
                                                </x-ui.badge>
                                            </td>
                                            <td class="px-3 py-2.5 text-right tabular-nums text-secondary">{{ $row['total_courses'] }}</td>
                                            <td class="px-3 py-2.5 text-right tabular-nums text-secondary">{{ $row['total_credits'] }}</td>
                                            <td class="py-2.5 pl-3 text-right font-semibold tabular-nums text-ink">
                                                {{ $row['ips'] !== null ? number_format($row['ips'], 2) : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">Mata Kuliah Semester Aktif</h2>
                        <p class="text-xs text-secondary">Daftar mata kuliah beserta status nilai dan jadwalnya.</p>
                    </div>
                    <a href="{{ route('academic.courses') }}" class="text-xs font-medium text-accent hover:underline">Lihat Semua &rarr;</a>
                </div>

                <div class="p-5">
                    @if ($activeCourses->isEmpty())
                        <x-ui.empty-state
                            title="Belum ada mata kuliah pada semester aktif"
                            description="Tambahkan mata kuliah pada semester aktif untuk mengelola jadwal, nilai, dan tugas."
                            actionLabel="Kelola Mata Kuliah"
                            :actionHref="route('academic.courses')"
                        />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($activeCourses as $course)
                                <div class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <a href="{{ route('academic.courses.show', $course) }}" class="text-sm font-medium text-ink hover:text-accent hover:underline">
                                            @if ($course->code)
                                                <span class="font-mono text-xs text-muted">{{ $course->code }}</span> &bull;
                                            @endif
                                            {{ $course->name }}
                                        </a>
                                        <p class="text-xs text-secondary">
                                            <span class="tabular-nums">{{ $course->credits }}</span> SKS
                                            @if ($course->lecturer)
                                                &bull; {{ $course->lecturer }}
                                            @endif
                                            &bull; <span class="tabular-nums">{{ $course->schedules->count() }}</span> sesi jadwal
                                        </p>
                                    </div>
                                    <div class="flex items-center">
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
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card padding="p-0">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Navigasi Cepat Akademik</h2>
                </div>
                <div class="divide-y divide-line text-xs">
                    <a href="{{ route('academic.schedules') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                        <span class="font-medium">Jadwal Kuliah Mingguan</span>
                        <span class="text-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('academic.grades') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                        <span class="font-medium">Nilai &amp; Skala Konversi</span>
                        <span class="text-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('academic.gpa-target') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                        <span class="font-medium">Target &amp; Simulasi IPK</span>
                        <span class="text-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('tasks.index') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                        <span class="font-medium">Tugas &amp; Deadline</span>
                        <span class="text-muted">&rarr;</span>
                    </a>
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Metode Perhitungan</h2>
                <p class="mt-2 text-xs leading-relaxed text-secondary">
                    IPS dan IPK dihitung secara deterministik oleh backend Laravel hanya dari nilai berstatus <strong class="text-ink">Final</strong> dengan opsi masuk IPK aktif. Nilai berstatus <strong class="text-ink">Draft</strong> diabaikan dan pembulatan hanya dilakukan pada tampilan.
                </p>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
