<x-app-layout title="Pomodoro Timer">
    <x-slot name="header">
        <x-ui.page-header
            title="Pomodoro Fokus"
            subtitle="Timer belajar terstruktur dengan penyimpanan sesi persisten di database dan statistik fokus."
        />
    </x-slot>

    @if (session('status'))
        <x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert type="danger" class="mb-4">
            <ul class="list-inside list-disc space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    {{-- Top Unified Metric Strip --}}
    <div class="mb-6 grid grid-cols-1 divide-y divide-line rounded-lg border border-line bg-surface sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
        <div class="p-4">
            <p class="text-xs font-medium text-secondary">Fokus Hari Ini</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $stats['today_focus_sessions'] }} sesi</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $stats['today_focus_minutes'] }} menit fokus tercatat</p>
        </div>
        <div class="p-4">
            <p class="text-xs font-medium text-secondary">Fokus Minggu Ini</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $stats['week_focus_sessions'] }} sesi</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $stats['week_focus_minutes'] }} menit sejak Senin</p>
        </div>
        <div class="p-4">
            <p class="text-xs font-medium text-secondary">Progres Siklus</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $stats['cycle_completed'] }} / {{ $stats['cycle_target'] }}</p>
            <p class="mt-0.5 text-xs text-muted">Sesi sebelum istirahat panjang</p>
        </div>
        <div class="p-4">
            <p class="text-xs font-medium text-secondary">Durasi Default</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $settings->focus_minutes }} / {{ $settings->short_break_minutes }} / {{ $settings->long_break_minutes }}</p>
            <p class="mt-0.5 text-xs text-muted">Fokus • Pendek • Panjang (menit)</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Distraction-Free Timer Workspace --}}
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card>
                @if ($activeSession)
                    @php
                        $plannedTotalSeconds = $activeSession->planned_minutes * 60;
                    @endphp
                    <div class="flex flex-col items-center py-6 text-center"
                         x-data="{
                             status: '{{ $activeSession->status }}',
                             planned: {{ $plannedTotalSeconds }},
                             elapsed: {{ $elapsedSeconds }},
                             timerId: null,
                             init() {
                                 if (this.status === 'running') {
                                     this.timerId = setInterval(() => {
                                         this.elapsed += 1;
                                     }, 1000);
                                 }
                             },
                             remaining() {
                                 return Math.max(0, this.planned - this.elapsed);
                             },
                             formatSeconds(sec) {
                                 const m = String(Math.floor(sec / 60)).padStart(2, '0');
                                 const s = String(sec % 60).padStart(2, '0');
                                 return m + ':' + s;
                             },
                             progressPercent() {
                                 if (this.planned <= 0) return 0;
                                 return Math.min(100, Math.round((this.elapsed / this.planned) * 100));
                             }
                         }">
                        <div class="flex items-center gap-2">
                            <x-ui.badge variant="{{ $activeSession->status === 'running' ? 'primary' : 'warning' }}">
                                {{ $activeSession->typeLabel() }} • {{ $activeSession->statusLabel() }}
                            </x-ui.badge>
                            <span class="text-xs text-secondary tabular-nums">Target {{ $activeSession->planned_minutes }} menit</span>
                        </div>

                        <div class="mt-5 font-mono text-6xl font-semibold tracking-tight text-ink tabular-nums"
                             x-text="formatSeconds(remaining())">
                            {{ sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60) }}
                        </div>

                        <p class="mt-2 text-xs text-secondary tabular-nums">
                            Dimulai {{ $activeSession->started_at->translatedFormat('H:i') }} WIB •
                            Berjalan <span x-text="formatSeconds(elapsed)">{{ sprintf('%02d:%02d', intdiv($elapsedSeconds, 60), $elapsedSeconds % 60) }}</span>
                        </p>

                        <div class="mt-4 h-1.5 w-full max-w-md overflow-hidden rounded-full bg-subtle">
                            <div class="h-full bg-accent transition-all duration-300" :style="'width: ' + progressPercent() + '%'"></div>
                        </div>

                        @if ($activeSession->task || $activeSession->course || $activeSession->notes)
                            <p class="mt-4 text-xs text-secondary">
                                @if ($activeSession->task)
                                    Task: <span class="font-medium text-ink">{{ $activeSession->task->title }}</span>
                                @endif
                                @if ($activeSession->course)
                                    @if ($activeSession->task) • @endif
                                    Mata Kuliah: <span class="font-medium text-ink">{{ $activeSession->course->name }}</span>
                                @endif
                                @if ($activeSession->notes)
                                    • {{ $activeSession->notes }}
                                @endif
                            </p>
                        @endif

                        <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5">
                            @if ($activeSession->status === 'running')
                                <form method="POST" action="{{ route('pomodoro.pause', $activeSession) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex h-9 items-center rounded-md border border-line bg-surface px-4 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                                        Jeda
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('pomodoro.resume', $activeSession) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-primary-button type="submit">Lanjutkan</x-primary-button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('pomodoro.complete', $activeSession) }}">
                                @csrf
                                @method('PATCH')
                                <x-primary-button type="submit">Selesaikan Sesi</x-primary-button>
                            </form>

                            <form method="POST" action="{{ route('pomodoro.cancel', $activeSession) }}" onsubmit="return confirm('Batalkan sesi Pomodoro ini?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex h-9 items-center rounded-md border border-line bg-surface px-4 text-xs font-medium text-danger transition-colors hover:bg-subtle">
                                    Batalkan
                                </button>
                            </form>
                        </div>

                        <p class="mt-5 text-[11px] text-muted">
                            Menutup tab tidak otomatis menyelesaikan sesi; waktu dihitung konsisten dari database saat diselesaikan.
                        </p>
                    </div>
                @else
                    <div class="py-4">
                        <div class="text-center">
                            <p class="text-xs font-medium uppercase tracking-wider text-secondary">Siap Memulai Sesi</p>
                            <p class="mt-2 font-mono text-5xl font-semibold text-ink tabular-nums">
                                {{ sprintf('%02d:00', $settings->focus_minutes) }}
                            </p>
                        </div>

                        <form method="POST" action="{{ route('pomodoro.start') }}" class="mx-auto mt-6 max-w-lg space-y-4">
                            @csrf

                            <div>
                                <x-input-label for="session_type" value="Mode Sesi" />
                                <select id="session_type" name="session_type" class="mt-1 block h-9 w-full">
                                    <option value="focus">Fokus ({{ $settings->focus_minutes }} menit)</option>
                                    <option value="short_break">Istirahat Pendek ({{ $settings->short_break_minutes }} menit)</option>
                                    <option value="long_break">Istirahat Panjang ({{ $settings->long_break_minutes }} menit)</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="task_id" value="Kaitkan ke Task (Opsional)" />
                                    <select id="task_id" name="task_id" class="mt-1 block h-9 w-full">
                                        <option value="">— Tanpa task spesifik —</option>
                                        @foreach ($tasks as $task)
                                            <option value="{{ $task->id }}">{{ $task->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="course_id" value="Mata Kuliah (Opsional)" />
                                    <select id="course_id" name="course_id" class="mt-1 block h-9 w-full">
                                        <option value="">— Tanpa mata kuliah —</option>
                                        @foreach ($courses as $course)
                                            <option value="{{ $course->id }}">{{ $course->code ? $course->code.' — ' : '' }}{{ $course->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <x-input-label for="notes" value="Target Fokus Singkat (Opsional)" />
                                <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full" placeholder="Contoh: Selesaikan BAB 2 laporan praktikum" />
                            </div>

                            <div class="flex justify-center pt-1">
                                <x-primary-button type="submit">Mulai Sesi Pomodoro</x-primary-button>
                            </div>
                        </form>
                    </div>
                @endif
            </x-ui.card>

            {{-- Session History --}}
            <x-ui.card padding="p-0">
                <div class="border-b border-line px-4 py-3">
                    <h2 class="text-sm font-semibold text-ink">Riwayat Sesi Terbaru</h2>
                </div>
                @if ($history->isEmpty())
                    <div class="p-6">
                        <x-ui.empty-state title="Belum ada riwayat sesi" description="Sesi yang diselesaikan atau dibatalkan akan tercatat di sini." />
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line text-xs">
                            <thead class="bg-subtle text-left text-[11px] font-semibold uppercase tracking-wider text-secondary">
                                <tr>
                                    <th class="px-4 py-2.5">Waktu</th>
                                    <th class="px-4 py-2.5">Jenis</th>
                                    <th class="px-4 py-2.5">Task / Mata Kuliah</th>
                                    <th class="px-4 py-2.5 text-right">Durasi</th>
                                    <th class="px-4 py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                @foreach ($history as $item)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-secondary tabular-nums">
                                            {{ $item->started_at->translatedFormat('d M Y H:i') }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-2.5 font-medium text-ink">
                                            {{ $item->typeLabel() }}
                                        </td>
                                        <td class="px-4 py-2.5 text-secondary">
                                            @if ($item->task || $item->course)
                                                {{ collect([$item->task?->title, $item->course?->name])->filter()->implode(' • ') }}
                                            @elseif ($item->notes)
                                                {{ $item->notes }}
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right font-medium text-ink tabular-nums">
                                            {{ sprintf('%d mnt %02d dtk', intdiv($item->duration_seconds, 60), $item->duration_seconds % 60) }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-2.5">
                                            <x-ui.badge variant="{{ $item->status === 'completed' ? 'success' : 'neutral' }}">
                                                {{ $item->statusLabel() }}
                                            </x-ui.badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        {{-- Right Column: Weekly Breakdown & Duration Settings --}}
        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Statistik 7 Hari Terakhir</h2>
                <div class="mt-3 divide-y divide-line">
                    @foreach ($stats['daily_breakdown'] as $day)
                        <div class="flex items-center justify-between py-2 text-xs">
                            <span class="text-secondary">{{ $day['date_label'] }}</span>
                            <span class="font-medium text-ink tabular-nums">{{ $day['sessions'] }} sesi ({{ $day['minutes'] }} mnt)</span>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Konfigurasi Durasi</h2>
                <p class="mt-0.5 text-xs text-secondary">Disinkronkan dengan pengaturan aplikasi Studora.</p>

                <form method="POST" action="{{ route('pomodoro.settings.update') }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="focus_minutes" value="Fokus (mnt)" />
                            <x-text-input id="focus_minutes" name="focus_minutes" type="number" min="5" max="120" class="mt-1 block w-full tabular-nums" :value="old('focus_minutes', $settings->focus_minutes)" required />
                        </div>
                        <div>
                            <x-input-label for="short_break_minutes" value="Pendek (mnt)" />
                            <x-text-input id="short_break_minutes" name="short_break_minutes" type="number" min="1" max="60" class="mt-1 block w-full tabular-nums" :value="old('short_break_minutes', $settings->short_break_minutes)" required />
                        </div>
                        <div>
                            <x-input-label for="long_break_minutes" value="Panjang (mnt)" />
                            <x-text-input id="long_break_minutes" name="long_break_minutes" type="number" min="5" max="90" class="mt-1 block w-full tabular-nums" :value="old('long_break_minutes', $settings->long_break_minutes)" required />
                        </div>
                        <div>
                            <x-input-label for="sessions_before_long_break" value="Sesi / Siklus" />
                            <x-text-input id="sessions_before_long_break" name="sessions_before_long_break" type="number" min="1" max="10" class="mt-1 block w-full tabular-nums" :value="old('sessions_before_long_break', $settings->sessions_before_long_break)" required />
                        </div>
                    </div>

                    <div class="pt-1">
                        <x-primary-button type="submit">Simpan Durasi</x-primary-button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
