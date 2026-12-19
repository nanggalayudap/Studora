<x-app-layout :title="$course->name">
    <x-slot name="header">
        <x-ui.page-header
            :title="$course->name"
            :subtitle="($course->code ? $course->code . ' • ' : '') . $course->credits . ' SKS • ' . $course->semester->name"
        >
            <x-slot name="actions">
                <a href="{{ route('academic.courses', ['semester_id' => $course->semester_id]) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                    &larr; Daftar Mata Kuliah
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-ui.card padding="p-0">
            <div class="border-b border-line px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Informasi Mata Kuliah</h2>
            </div>
            <dl class="divide-y divide-line px-5 text-xs">
                <div class="flex justify-between py-2.5">
                    <dt class="text-secondary">Kode</dt>
                    <dd class="font-mono font-medium text-ink">{{ $course->code ?? '-' }}</dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-secondary">SKS</dt>
                    <dd class="font-medium tabular-nums text-ink">{{ $course->credits }}</dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-secondary">Dosen</dt>
                    <dd class="font-medium text-ink">{{ $course->lecturer ?? '-' }}</dd>
                </div>
                <div class="py-2.5">
                    <dt class="text-secondary">Catatan</dt>
                    <dd class="mt-1 leading-relaxed text-ink">{{ $course->notes ?: 'Tidak ada catatan.' }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card padding="p-0">
            <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Jadwal Kuliah</h2>
                <a href="{{ route('academic.schedules', ['semester_id' => $course->semester_id]) }}" class="text-xs font-medium text-accent hover:underline">Kelola &rarr;</a>
            </div>
            <div class="p-5">
                @if ($course->schedules->isEmpty())
                    <p class="text-xs text-secondary">Belum ada jadwal kuliah terdaftar.</p>
                @else
                    <ul class="divide-y divide-line text-xs">
                        @foreach ($course->schedules as $sch)
                            <li class="py-2.5 first:pt-0 last:pb-0">
                                <p class="font-medium text-ink">{{ $sch->dayLabel() }} &bull; <span class="tabular-nums">{{ $sch->formattedTimeRange() }}</span></p>
                                <p class="mt-0.5 text-secondary">{{ $sch->room ? 'Ruang ' . $sch->room : 'Ruang belum diatur' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card padding="p-0">
            <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Nilai &amp; Tugas Terkait</h2>
                <a href="{{ route('academic.grades', ['semester_id' => $course->semester_id]) }}" class="text-xs font-medium text-accent hover:underline">Nilai &rarr;</a>
            </div>

            <div class="space-y-4 p-5">
                <div class="rounded-md border border-line bg-subtle/50 p-3">
                    <p class="text-xs text-secondary">Status Nilai Akademik</p>
                    @if ($course->grade)
                        <p class="mt-1 text-base font-semibold tabular-nums text-ink">
                            {{ $course->grade->letter_grade ?? '-' }}
                            <span class="text-xs font-normal text-secondary">
                                (Bobot: {{ $course->grade->grade_point !== null ? number_format($course->grade->grade_point, 2) : '-' }}, {{ ucfirst($course->grade->status) }})
                            </span>
                        </p>
                    @else
                        <p class="mt-1 text-xs font-medium text-secondary">Belum diinput</p>
                    @endif
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-xs font-medium text-secondary">Tasks ({{ $course->tasks->count() }})</h3>
                        <a href="{{ route('tasks.index', ['course_id' => $course->id]) }}" class="text-xs font-medium text-accent hover:underline">Buka Tasks &rarr;</a>
                    </div>
                    @if ($course->tasks->isEmpty())
                        <p class="text-xs text-secondary">Belum ada tugas terkait mata kuliah ini.</p>
                    @else
                        <ul class="divide-y divide-line border-t border-line text-xs">
                            @foreach ($course->tasks as $task)
                                <li class="flex items-center justify-between py-2">
                                    <span class="font-medium text-ink">{{ $task->title }}</span>
                                    <x-ui.badge :variant="$task->status === 'done' ? 'success' : ($task->isOverdue() ? 'danger' : 'neutral')">
                                        {{ $task->statusLabel() }}
                                    </x-ui.badge>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </x-ui.card>
    </div>
</x-app-layout>
