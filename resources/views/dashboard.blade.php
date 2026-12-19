<x-app-layout title="Dashboard">
    <x-slot name="header">
        <x-ui.page-header
            :title="$greeting . ', ' . $user->name"
            :subtitle="$todayFormatted . ' — Ringkasan aktivitas akademik, praktikum, dan produktivitas pribadi.'"
        >
            <x-slot name="actions">
                <a href="{{ route('tasks.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-indigo-500">
                    Kelola Tasks
                </a>
                <a href="{{ route('settings.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Pengaturan
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    {{-- Summary Strip --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card
            label="Semester Aktif"
            :value="$summary['active_semester']?->name ?? 'Belum diatur'"
            :hint="'Total SKS: ' . $summary['active_semester_credits'] . ' SKS'"
            :href="route('academic.semesters')"
            tone="indigo"
        >
            <x-slot name="icon">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347" />
                </svg>
            </x-slot>
        </x-ui.stat-card>

        <x-ui.stat-card
            label="IPS / IPK Terakhir"
            :value="($summary['latest_ips'] !== null ? number_format($summary['latest_ips'], 2) : '-') . ' / ' . ($summary['cumulative_ipk'] !== null ? number_format($summary['cumulative_ipk'], 2) : '-')"
            :hint="$summary['counted_credits'] > 0 ? $summary['counted_credits'] . ' SKS terhitung final' : 'Menunggu nilai final akademik'"
            :href="route('academic.grades')"
            tone="emerald"
        >
            <x-slot name="icon">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                </svg>
            </x-slot>
        </x-ui.stat-card>

        <x-ui.stat-card
            label="Kelas Praktikum Dikelola"
            value="0"
            hint="0 penilaian belum lengkap"
            :href="route('practicum.classes')"
            tone="amber"
        >
            <x-slot name="icon">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 0 1-.659 1.591L5 14.5M14.25 3.104v5.714c0 .597.237 1.17.659 1.591L19.8 15.3" />
                </svg>
            </x-slot>
        </x-ui.stat-card>

        <x-ui.stat-card
            label="Tugas Mendekati Deadline"
            :value="(string) $summary['due_soon_tasks_count']"
            :hint="$summary['overdue_tasks_count'] . ' overdue'"
            :href="route('tasks.index')"
            tone="rose"
        >
            <x-slot name="icon">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </x-slot>
        </x-ui.stat-card>
    </div>

    {{-- Optional AI Daily Briefing (only shown when AI is enabled) --}}
    @if ($aiEnabled)
        <x-ui.card class="border-indigo-200/80 bg-indigo-50/40 dark:border-indigo-900/70 dark:bg-indigo-950/20">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="primary">Studora AI Daily Briefing</x-ui.badge>
                        @unless($openRouterConfigured)
                            <x-ui.badge variant="warning">API Key belum diatur</x-ui.badge>
                        @endunless
                    </div>
                    <p class="text-sm text-slate-700 dark:text-slate-300">
                        Briefing otomatis akan tersedia setelah integrasi OpenRouter diaktifkan pada Fase 5.
                    </p>
                </div>
                <a href="{{ route('ai.index') }}" class="shrink-0 text-xs font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                    Buka Studora AI &rarr;
                </a>
            </div>
        </x-ui.card>
    @endif

    {{-- Main Dashboard Widgets --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Left Column (2/3) --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Jadwal Kuliah Hari Ini --}}
            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Jadwal Kuliah Hari Ini</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Berdasarkan jadwal mingguan mata kuliah semester aktif.</p>
                    </div>
                    <a href="{{ route('academic.schedules') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                        Kelola Jadwal &rarr;
                    </a>
                </div>

                @if ($summary['today_schedules']->isEmpty())
                    <x-ui.empty-state
                        title="Tidak ada jadwal kuliah hari ini"
                        description="Pastikan semester aktif telah dipilih dan jadwal kuliah mingguan sudah ditambahkan."
                        actionLabel="Lihat Jadwal Kuliah"
                        :actionHref="route('academic.schedules')"
                    />
                @else
                    <div class="space-y-2.5">
                        @foreach ($summary['today_schedules'] as $sch)
                            <div class="flex items-center justify-between rounded-lg border border-slate-200/80 bg-slate-50/70 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $sch->course->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $sch->room ? 'Ruang: ' . $sch->room : 'Ruang belum diisi' }}
                                        @if ($sch->course->lecturer)
                                            &bull; {{ $sch->course->lecturer }}
                                        @endif
                                    </p>
                                </div>
                                <x-ui.badge variant="primary">{{ $sch->formattedTimeRange() }}</x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            {{-- Tugas Mendekati Deadline & Overdue --}}
            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Tugas &amp; Deadline Terdekat</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Prioritas tugas akademik, praktikum, dan agenda pribadi.</p>
                    </div>
                    <a href="{{ route('tasks.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                        Buka Tasks &rarr;
                    </a>
                </div>

                @if ($summary['upcoming_tasks']->isEmpty())
                    <x-ui.empty-state
                        title="Belum ada tugas aktif"
                        description="Belum ada deadline mendesak maupun tugas yang melewati batas waktu."
                        actionLabel="Buka Modul Tasks"
                        :actionHref="route('tasks.index')"
                    />
                @else
                    <div class="space-y-2.5">
                        @foreach ($summary['upcoming_tasks'] as $task)
                            <div class="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between {{ $task->isOverdue() ? 'border-rose-300 bg-rose-50/50 dark:border-rose-900 dark:bg-rose-950/20' : 'border-slate-200/80 dark:border-slate-800' }}">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-900 dark:text-white">{{ $task->title }}</span>
                                        @if ($task->isOverdue())
                                            <x-ui.badge variant="danger">Overdue</x-ui.badge>
                                        @endif
                                        <x-ui.badge :variant="match($task->priority) { 'urgent' => 'danger', 'high' => 'warning', default => 'neutral' }">
                                            {{ $task->priorityLabel() }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        {{ $task->course?->name ?? ($task->category ?? 'Umum') }}
                                        @if ($task->due_at)
                                            &bull; Deadline: {{ \App\Support\Formatters::dateTime($task->due_at) }}
                                        @endif
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('tasks.status', $task) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="done">
                                    <button type="submit" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300">
                                        Selesai
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            {{-- Ringkasan Praktikum Aktif & Penilaian Belum Lengkap --}}
            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Ringkasan Praktikum Aktif</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Status kelas praktikum dan komponen penilaian yang belum lengkap.</p>
                    </div>
                    <a href="{{ route('practicum.overview') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                        Buka Practicum &rarr;
                    </a>
                </div>

                <x-ui.empty-state
                    title="Belum ada periode atau kelas praktikum aktif"
                    description="Setelah modul Practicum tersedia (Fase 3), daftar kelas asprak dan pekerjaan penilaian yang belum lengkap akan muncul di sini."
                    actionLabel="Overview Praktikum"
                    :actionHref="route('practicum.overview')"
                />
            </x-ui.card>
        </div>

        {{-- Right Column (1/3) --}}
        <div class="space-y-6">
            {{-- Ringkasan Akademik --}}
            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Ringkasan Akademik</h2>
                    <a href="{{ route('academic.overview') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Detail &rarr;</a>
                </div>
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                        <dt class="text-slate-500 dark:text-slate-400">Semester Aktif</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $summary['active_semester']?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                        <dt class="text-slate-500 dark:text-slate-400">SKS Semester Aktif</dt>
                        <dd class="font-medium tabular-nums text-slate-900 dark:text-slate-100">{{ $summary['active_semester_credits'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                        <dt class="text-slate-500 dark:text-slate-400">IPS Terakhir</dt>
                        <dd class="font-medium tabular-nums text-slate-900 dark:text-slate-100">
                            {{ $summary['latest_ips'] !== null ? number_format($summary['latest_ips'], 2) : '-' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">IPK Kumulatif</dt>
                        <dd class="font-semibold tabular-nums text-indigo-600 dark:text-indigo-400">
                            {{ $summary['cumulative_ipk'] !== null ? number_format($summary['cumulative_ipk'], 2) : '-' }}
                        </dd>
                    </div>
                </dl>
            </x-ui.card>

            {{-- Ringkasan Pomodoro --}}
            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Ringkasan Pomodoro</h2>
                    <a href="{{ route('pomodoro.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">Buka Timer &rarr;</a>
                </div>
                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/70">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Hari Ini</p>
                        <p class="mt-1 text-lg font-semibold tabular-nums text-slate-900 dark:text-white">0 sesi</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/70">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Minggu Ini</p>
                        <p class="mt-1 text-lg font-semibold tabular-nums text-slate-900 dark:text-white">0 mnt</p>
                    </div>
                </div>
            </x-ui.card>

            {{-- Aktivitas Terbaru --}}
            <x-ui.card>
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">Aktivitas Terbaru</h2>
                    <x-ui.badge variant="neutral">Log Sistem</x-ui.badge>
                </div>

                @if ($recentActivities->isEmpty())
                    <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        Belum ada aktivitas tercatat. Perubahan pengaturan, nilai, dan tindakan penting akan muncul di sini.
                    </p>
                @else
                    <ul class="space-y-3">
                        @foreach ($recentActivities as $activity)
                            <li class="flex items-start gap-2.5 text-xs">
                                <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-indigo-500"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-slate-700 dark:text-slate-200">{{ $activity->description }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">
                                        {{ \App\Support\Formatters::dateTime($activity->created_at) }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
