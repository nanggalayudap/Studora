<x-app-layout title="Dashboard">
    <x-slot name="header">
        <x-ui.page-header
            :title="$greeting . ', ' . $user->name"
            :subtitle="$todayFormatted . ' — Ringkasan jadwal, tugas, capaian akademik, dan praktikum.'"
        >
            <x-slot name="actions">
                <a href="{{ route('tasks.index') }}"
                   class="inline-flex h-8 items-center rounded-md bg-accent px-3 text-xs font-medium text-white dark:text-[#111315] transition-colors hover:bg-accent-hover">
                    + Catat Tugas
                </a>
                <a href="{{ route('practicum.scores') }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    Input Nilai Praktikum
                </a>
                <a href="{{ route('pomodoro.index') }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    Timer Fokus
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    {{-- Panduan Pintas untuk Pengguna Baru (bisa disembunyikan) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-subtle/40 px-4 py-2.5 text-xs">
        <p class="text-secondary">
            <span class="font-medium text-ink">Butuh cepat?</span>
            Atur <a href="{{ route('academic.semesters') }}" class="font-medium text-accent hover:underline">Semester &amp; Kuliah</a>,
            catat <a href="{{ route('tasks.index') }}" class="font-medium text-accent hover:underline">Tugas</a>,
            isi <a href="{{ route('practicum.scores') }}" class="font-medium text-accent hover:underline">Nilai Praktikum</a>,
            atau <a href="{{ route('ai.index') }}" class="font-medium text-accent hover:underline">Tanya AI</a>.
        </p>
        <a href="{{ route('calendar.index') }}" class="shrink-0 font-medium text-accent hover:underline">
            Lihat Kalender Lengkap &rarr;
        </a>
    </div>

    {{-- Unified Metric Strip (no individual decorative cards) --}}
    <div class="grid grid-cols-1 divide-y divide-line rounded-lg border border-line bg-surface sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
        <a href="{{ route('academic.semesters') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">Semester Aktif</p>
            <p class="mt-1 truncate text-base font-semibold text-ink">{{ $summary['active_semester']?->name ?? 'Belum diatur' }}</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $summary['active_semester_credits'] }} SKS terdaftar</p>
        </a>

        <a href="{{ route('academic.grades') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">IPS / IPK Terakhir</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">
                {{ $summary['latest_ips'] !== null ? number_format($summary['latest_ips'], 2) : '-' }}
                <span class="font-normal text-muted">/</span>
                {{ $summary['cumulative_ipk'] !== null ? number_format($summary['cumulative_ipk'], 2) : '-' }}
            </p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">
                {{ $summary['counted_credits'] > 0 ? $summary['counted_credits'] . ' SKS final' : 'Menunggu nilai final' }}
            </p>
        </a>

        <a href="{{ route('practicum.classes') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">Kelas Praktikum</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $practicumSummary['managed_classes_count'] }}</p>
            <p class="mt-0.5 text-xs tabular-nums {{ $practicumSummary['total_incomplete_cells'] > 0 ? 'text-warning font-medium' : 'text-muted' }}">
                {{ $practicumSummary['total_incomplete_cells'] }} nilai belum lengkap
            </p>
        </a>

        <a href="{{ route('tasks.index') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">Tugas Mendekati Deadline</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $summary['due_soon_tasks_count'] }}</p>
            <p class="mt-0.5 text-xs tabular-nums {{ $summary['overdue_tasks_count'] > 0 ? 'text-danger font-medium' : 'text-muted' }}">
                {{ $summary['overdue_tasks_count'] }} melewati batas waktu
            </p>
        </a>
    </div>

    {{-- Optional AI Daily Briefing (only shown when AI is enabled) --}}
    @if ($aiEnabled)
        <div class="flex flex-col gap-2 rounded-lg border border-line border-l-2 border-l-accent bg-surface px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-0.5">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-ink">Studora AI Daily Briefing</span>
                    @unless($openRouterConfigured)
                        <x-ui.badge variant="warning">API Key belum diatur</x-ui.badge>
                    @endunless
                </div>
                <p class="text-xs text-secondary">
                    Gunakan Studora AI untuk analisis IPS/IPK, evaluasi agregat praktikum teranonimisasi, dan prioritas agenda harian.
                </p>
            </div>
            <a href="{{ route('ai.index') }}" class="shrink-0 text-xs font-medium text-accent hover:underline">
                Buka Studora AI &rarr;
            </a>
        </div>
    @endif

    {{-- Main Workspace Grid --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left Column (2/3) --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Jadwal Kuliah Hari Ini --}}
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">Jadwal Kuliah Hari Ini</h2>
                        <p class="text-xs text-secondary">Jadwal mingguan semester aktif.</p>
                    </div>
                    <a href="{{ route('academic.schedules') }}" class="text-xs font-medium text-accent hover:underline">
                        Kelola &rarr;
                    </a>
                </div>

                <div class="p-5">
                    @if ($summary['today_schedules']->isEmpty())
                        <x-ui.empty-state
                            title="Tidak ada jadwal kuliah hari ini"
                            description="Pastikan semester aktif telah dipilih dan jadwal mingguan sudah ditambahkan."
                            actionLabel="Lihat Jadwal Kuliah"
                            :actionHref="route('academic.schedules')"
                        />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($summary['today_schedules'] as $sch)
                                <div class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink">{{ $sch->course->name }}</p>
                                        <p class="text-xs text-secondary">
                                            {{ $sch->room ? 'Ruang ' . $sch->room : 'Ruang belum diisi' }}
                                            @if ($sch->course->lecturer)
                                                &bull; {{ $sch->course->lecturer }}
                                            @endif
                                        </p>
                                    </div>
                                    <span class="shrink-0 font-mono text-xs tabular-nums text-secondary">{{ $sch->formattedTimeRange() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>

            {{-- Tugas Mendekati Deadline & Overdue --}}
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">Tugas &amp; Deadline Terdekat</h2>
                        <p class="text-xs text-secondary">Prioritas tugas akademik, praktikum, dan agenda pribadi.</p>
                    </div>
                    <a href="{{ route('tasks.index') }}" class="text-xs font-medium text-accent hover:underline">
                        Buka Tasks &rarr;
                    </a>
                </div>

                <div class="p-5">
                    @if ($summary['upcoming_tasks']->isEmpty())
                        <x-ui.empty-state
                            title="Belum ada tugas aktif"
                            description="Belum ada deadline mendesak maupun tugas yang melewati batas waktu."
                            actionLabel="Buka Modul Tasks"
                            :actionHref="route('tasks.index')"
                        />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($summary['upcoming_tasks'] as $task)
                                <div class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-medium text-ink">{{ $task->title }}</span>
                                            @if ($task->isOverdue())
                                                <x-ui.badge variant="danger">Overdue</x-ui.badge>
                                            @endif
                                            @if (in_array($task->priority, ['urgent', 'high'], true))
                                                <x-ui.badge :variant="$task->priority === 'urgent' ? 'danger' : 'warning'">
                                                    {{ $task->priorityLabel() }}
                                                </x-ui.badge>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-xs text-secondary">
                                            {{ $task->course?->name ?? ($task->category ?? 'Umum') }}
                                            @if ($task->due_at)
                                                &bull; <span class="tabular-nums {{ $task->isOverdue() ? 'text-danger' : '' }}">{{ \App\Support\Formatters::dateTime($task->due_at) }}</span>
                                            @endif
                                        </p>
                                    </div>

                                    <form method="POST" action="{{ route('tasks.status', $task) }}" class="shrink-0">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="done">
                                        <button type="submit" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                                            Tandai Selesai
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>

            {{-- Ringkasan Praktikum Aktif --}}
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">Ringkasan Praktikum Aktif</h2>
                        <p class="text-xs text-secondary">Kelas praktikum aktif dan penilaian yang belum lengkap.</p>
                    </div>
                    <a href="{{ route('practicum.overview') }}" class="text-xs font-medium text-accent hover:underline">
                        Buka Practicum &rarr;
                    </a>
                </div>

                <div class="p-5">
                    @if ($practicumSummary['class_summaries']->isEmpty())
                        <x-ui.empty-state
                            title="Belum ada periode atau kelas praktikum aktif"
                            description="Buat periode praktikum aktif, mata praktikum, dan kelas untuk memantau kelengkapan penilaian di sini."
                            actionLabel="Overview Praktikum"
                            :actionHref="route('practicum.overview')"
                        />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($practicumSummary['class_summaries']->take(5) as $item)
                                @php $cls = $item['class']; @endphp
                                <div class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <a href="{{ route('practicum.classes.show', $cls) }}" class="text-sm font-medium text-ink hover:text-accent hover:underline">
                                            {{ $cls->name }}
                                        </a>
                                        <p class="text-xs text-secondary">
                                            {{ $cls->subject->name }} &bull;
                                            <span class="tabular-nums">{{ $item['active_enrollments'] }}</span> praktikan &bull;
                                            <span class="tabular-nums">{{ $item['filled_cells'] }}/{{ $item['expected_cells'] }}</span> nilai terisi
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if ($item['incomplete_cells'] > 0)
                                            <x-ui.badge variant="warning">{{ $item['incomplete_cells'] }} kosong</x-ui.badge>
                                        @elseif ($item['expected_cells'] > 0)
                                            <x-ui.badge variant="success">Lengkap</x-ui.badge>
                                        @endif
                                        <a href="{{ route('practicum.scores', ['class_id' => $cls->id]) }}" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                            Input Nilai
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>

        {{-- Right Column (1/3) --}}
        <div class="space-y-6">
            {{-- Ringkasan Akademik --}}
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Ringkasan Akademik</h2>
                    <a href="{{ route('academic.overview') }}" class="text-xs font-medium text-accent hover:underline">Detail &rarr;</a>
                </div>
                <dl class="divide-y divide-line px-5 text-sm">
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-xs text-secondary">Semester Aktif</dt>
                        <dd class="text-xs font-medium text-ink">{{ $summary['active_semester']?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-xs text-secondary">SKS Semester Aktif</dt>
                        <dd class="text-xs font-medium tabular-nums text-ink">{{ $summary['active_semester_credits'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-xs text-secondary">IPS Terakhir</dt>
                        <dd class="text-xs font-medium tabular-nums text-ink">
                            {{ $summary['latest_ips'] !== null ? number_format($summary['latest_ips'], 2) : '-' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-xs text-secondary">IPK Kumulatif</dt>
                        <dd class="text-sm font-semibold tabular-nums text-accent">
                            {{ $summary['cumulative_ipk'] !== null ? number_format($summary['cumulative_ipk'], 2) : '-' }}
                        </dd>
                    </div>
                </dl>
            </x-ui.card>

            {{-- Ringkasan Pomodoro --}}
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Timer Fokus (Pomodoro)</h2>
                    <a href="{{ route('pomodoro.index') }}" class="text-xs font-medium text-accent hover:underline">Mulai &rarr;</a>
                </div>
                <div class="grid grid-cols-2 divide-x divide-line">
                    <div class="p-4">
                        <p class="text-xs text-secondary">Hari Ini</p>
                        <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $pomodoroStats['today_focus_sessions'] }} sesi</p>
                    </div>
                    <div class="p-4">
                        <p class="text-xs text-secondary">Minggu Ini</p>
                        <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $pomodoroStats['week_focus_minutes'] }} mnt</p>
                    </div>
                </div>
            </x-ui.card>

            {{-- Aktivitas Terbaru --}}
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Aktivitas Terbaru</h2>
                    <span class="text-[11px] text-muted">Log sistem</span>
                </div>

                <div class="p-5">
                    @if ($recentActivities->isEmpty())
                        <p class="text-xs leading-relaxed text-secondary">
                            Belum ada aktivitas tercatat. Perubahan pengaturan, nilai, dan tindakan penting akan muncul di sini.
                        </p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($recentActivities as $activity)
                                <li class="py-2.5 first:pt-0 last:pb-0">
                                    <p class="text-xs text-ink">{{ $activity->description }}</p>
                                    <p class="mt-0.5 text-[11px] tabular-nums text-muted">
                                        {{ \App\Support\Formatters::dateTime($activity->created_at) }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
