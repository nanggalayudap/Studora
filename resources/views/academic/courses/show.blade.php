<x-app-layout :title="$course->name">
    <x-slot name="header">
        <x-ui.page-header
            :title="$course->name"
            :subtitle="($course->code ? $course->code . ' • ' : '') . $course->credits . ' SKS • ' . $course->semester->name"
        >
            <x-slot name="actions">
                <a href="{{ route('academic.courses', ['semester_id' => $course->semester_id]) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    &larr; Daftar Mata Kuliah
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-ui.card>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Informasi Mata Kuliah</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                    <dt class="text-slate-500 dark:text-slate-400">Kode</dt>
                    <dd class="font-medium">{{ $course->code ?? '-' }}</dd>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                    <dt class="text-slate-500 dark:text-slate-400">SKS</dt>
                    <dd class="font-medium tabular-nums">{{ $course->credits }}</dd>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                    <dt class="text-slate-500 dark:text-slate-400">Dosen</dt>
                    <dd class="font-medium">{{ $course->lecturer ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Catatan</dt>
                    <dd class="mt-1 text-xs text-slate-700 dark:text-slate-300">{{ $course->notes ?: 'Tidak ada catatan.' }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card>
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Jadwal Kuliah</h2>
                <a href="{{ route('academic.schedules', ['semester_id' => $course->semester_id]) }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400">Kelola &rarr;</a>
            </div>
            @if ($course->schedules->isEmpty())
                <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada jadwal kuliah terdaftar.</p>
            @else
                <ul class="space-y-2.5 text-sm">
                    @foreach ($course->schedules as $sch)
                        <li class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/70">
                            <p class="font-medium text-slate-900 dark:text-slate-100">{{ $sch->dayLabel() }} &bull; {{ $sch->formattedTimeRange() }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $sch->room ? 'Ruang: ' . $sch->room : 'Ruang belum diatur' }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card>
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Nilai &amp; Tugas Terkait</h2>
                <a href="{{ route('academic.grades', ['semester_id' => $course->semester_id]) }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400">Nilai &rarr;</a>
            </div>

            <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/70">
                <p class="text-xs text-slate-500 dark:text-slate-400">Status Nilai Akademik</p>
                @if ($course->grade)
                    <p class="mt-1 text-lg font-bold text-slate-900 dark:text-white">
                        {{ $course->grade->letter_grade ?? '-' }}
                        <span class="text-sm font-normal text-slate-500">
                            (Bobot: {{ $course->grade->grade_point !== null ? number_format($course->grade->grade_point, 2) : '-' }}, {{ ucfirst($course->grade->status) }})
                        </span>
                    </p>
                @else
                    <p class="mt-1 text-sm font-medium text-slate-600 dark:text-slate-300">Belum diinput</p>
                @endif
            </div>

            <div class="mt-4">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tasks ({{ $course->tasks->count() }})</h3>
                    <a href="{{ route('tasks.index', ['course_id' => $course->id]) }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400">Buka Tasks &rarr;</a>
                </div>
                @if ($course->tasks->isEmpty())
                    <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada tugas terkait mata kuliah ini.</p>
                @else
                    <ul class="space-y-2 text-xs">
                        @foreach ($course->tasks as $task)
                            <li class="flex items-center justify-between rounded-md border border-slate-100 px-3 py-2 dark:border-slate-800">
                                <span class="font-medium text-slate-800 dark:text-slate-200">{{ $task->title }}</span>
                                <x-ui.badge :variant="$task->status === 'done' ? 'success' : ($task->isOverdue() ? 'danger' : 'neutral')">
                                    {{ $task->statusLabel() }}
                                </x-ui.badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-ui.card>
    </div>
</x-app-layout>
