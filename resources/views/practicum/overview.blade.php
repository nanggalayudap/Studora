<x-app-layout title="Overview Praktikum">
    <x-slot name="header">
        <x-ui.page-header
            title="Overview Praktikum"
            subtitle="Pantau periode praktikum aktif, kelas yang dikelola, dan kelengkapan input nilai."
        >
            <x-slot name="actions">
                <a href="{{ route('practicum.classes') }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    Kelola Kelas
                </a>
                <a href="{{ route('practicum.scores') }}" class="inline-flex h-8 items-center rounded-md bg-accent px-3 text-xs font-medium text-white dark:text-[#111315] transition-colors hover:bg-accent-hover">
                    Input Nilai
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    {{-- Metric Strip --}}
    <div class="grid grid-cols-1 divide-y divide-line rounded-lg border border-line bg-surface sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
        <a href="{{ route('practicum.periods') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">Periode Aktif</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $summary['active_periods_count'] }}</p>
            <p class="mt-0.5 text-xs text-muted">Periode praktikum berjalan</p>
        </a>

        <a href="{{ route('practicum.classes') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">Kelas Dikelola</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $summary['managed_classes_count'] }}</p>
            <p class="mt-0.5 text-xs text-muted">Pada periode aktif</p>
        </a>

        <a href="{{ route('practicum.practicants') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">Praktikan Aktif</p>
            <p class="mt-1 text-base font-semibold tabular-nums text-ink">{{ $summary['total_active_practicants'] }}</p>
            <p class="mt-0.5 text-xs text-muted">Praktikan unik terdaftar</p>
        </a>

        <a href="{{ route('practicum.scores') }}" class="block p-4 transition-colors hover:bg-subtle/60">
            <p class="text-xs font-medium text-secondary">Nilai Belum Lengkap</p>
            <p class="mt-1 text-base font-semibold tabular-nums {{ $summary['total_incomplete_cells'] > 0 ? 'text-warning' : 'text-ink' }}">{{ $summary['total_incomplete_cells'] }}</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $summary['classes_with_incomplete_count'] }} kelas perlu dilengkapi</p>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">Kelas Praktikum Aktif</h2>
                        <p class="text-xs text-secondary">Progres kelengkapan input nilai per kelas.</p>
                    </div>
                    <a href="{{ route('practicum.classes') }}" class="text-xs font-medium text-accent hover:underline">Lihat Semua &rarr;</a>
                </div>

                <div class="p-5">
                    @if ($summary['class_summaries']->isEmpty())
                        <x-ui.empty-state
                            title="Belum ada kelas pada periode aktif"
                            description="Buat periode praktikum aktif, mata praktikum, dan kelas terlebih dahulu."
                            actionLabel="Kelola Periode"
                            :actionHref="route('practicum.periods')"
                        />
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-sm">
                                <thead>
                                    <tr class="text-left text-xs font-medium text-secondary">
                                        <th class="pb-2.5 pr-4">Kelas</th>
                                        <th class="px-3 pb-2.5">Mata Praktikum</th>
                                        <th class="px-3 pb-2.5 text-right">Praktikan</th>
                                        <th class="px-3 pb-2.5 text-right">Assessment</th>
                                        <th class="px-3 pb-2.5 text-right">Terisi</th>
                                        <th class="pb-2.5 pl-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($summary['class_summaries'] as $item)
                                        @php $cls = $item['class']; @endphp
                                        <tr class="hover:bg-subtle/40">
                                            <td class="py-2.5 pr-4 font-medium text-ink">
                                                <a href="{{ route('practicum.classes.show', $cls) }}" class="hover:text-accent hover:underline">
                                                    {{ $cls->name }}
                                                </a>
                                            </td>
                                            <td class="px-3 py-2.5 text-xs text-secondary">
                                                {{ $cls->subject->name }} ({{ $cls->subject->period->name }})
                                            </td>
                                            <td class="px-3 py-2.5 text-right tabular-nums text-secondary">{{ $item['active_enrollments'] }}</td>
                                            <td class="px-3 py-2.5 text-right tabular-nums text-secondary">{{ $item['active_assessments'] }}</td>
                                            <td class="px-3 py-2.5 text-right tabular-nums">
                                                <span class="font-medium text-ink">{{ $item['filled_cells'] }}/{{ $item['expected_cells'] }}</span>
                                                @if ($item['incomplete_cells'] > 0)
                                                    <span class="ml-1 text-xs text-warning">(-{{ $item['incomplete_cells'] }})</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 pl-3 text-right">
                                                <a href="{{ route('practicum.scores', ['class_id' => $cls->id]) }}" class="text-xs font-medium text-accent hover:underline">
                                                    Input Nilai
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>

        <x-ui.card padding="p-0" class="self-start">
            <div class="border-b border-line px-5 py-3.5">
                <h2 class="text-sm font-semibold text-ink">Alur Manajemen Asprak</h2>
            </div>
            <div class="divide-y divide-line text-xs">
                <a href="{{ route('practicum.periods') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                    <span>1. Periode Praktikum</span>
                    <span class="text-muted">&rarr;</span>
                </a>
                <a href="{{ route('practicum.subjects') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                    <span>2. Mata Praktikum</span>
                    <span class="text-muted">&rarr;</span>
                </a>
                <a href="{{ route('practicum.classes') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                    <span>3. Kelas &amp; Enrollment Praktikan</span>
                    <span class="text-muted">&rarr;</span>
                </a>
                <a href="{{ route('practicum.modules') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                    <span>4. Modul &amp; Komponen Assessment</span>
                    <span class="text-muted">&rarr;</span>
                </a>
                <a href="{{ route('practicum.scores') }}" class="flex items-center justify-between px-5 py-3 text-ink transition-colors hover:bg-subtle">
                    <span>5. Matriks Input Nilai</span>
                    <span class="text-muted">&rarr;</span>
                </a>
            </div>
        </x-ui.card>
    </div>
</x-app-layout>
