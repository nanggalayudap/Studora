<x-app-layout title="Analitik Praktikum">
    <x-slot name="header">
        <x-ui.page-header
            title="Analitik Praktikum"
            subtitle="Statistik kelas deterministik, distribusi nilai, ranking, performa modul, dan perbandingan antarkelas."
        >
            @if ($selectedClass)
                <x-slot name="actions">
                    <a href="{{ route('practicum.exports', ['class_id' => $selectedClass->id, 'report_type' => 'analytics']) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                        Export Analitik
                    </a>
                </x-slot>
            @endif
        </x-ui.page-header>
    </x-slot>

    {{-- Filter Bar --}}
    <x-ui.card padding="p-4">
        <form method="GET" action="{{ route('practicum.analytics') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-6">
            <select name="period_id" onchange="this.form.submit()" class="h-9 text-xs">
                <option value="">Semua Periode</option>
                @foreach ($periods as $p)
                    <option value="{{ $p->id }}" @selected($selectedPeriodId === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>

            <select name="subject_id" onchange="this.form.submit()" class="h-9 text-xs">
                <option value="">Semua Mata Praktikum</option>
                @foreach ($subjects as $s)
                    <option value="{{ $s->id }}" @selected($selectedSubjectId === $s->id)>{{ $s->name }}</option>
                @endforeach
            </select>

            <select name="class_id" onchange="this.form.submit()" class="h-9 text-xs">
                @foreach ($classes as $cls)
                    <option value="{{ $cls->id }}" @selected($selectedClass?->id === $cls->id)>
                        {{ $cls->name }} — {{ $cls->subject->name }}
                    </option>
                @endforeach
            </select>

            <select name="module_id" class="h-9 text-xs">
                <option value="">Semua Modul</option>
                @foreach ($modules as $mod)
                    <option value="{{ $mod->id }}" @selected($selectedModuleId === $mod->id)>M{{ $mod->module_number }}: {{ $mod->name }}</option>
                @endforeach
            </select>

            <select name="assessment_type" class="h-9 text-xs">
                <option value="">Semua Jenis Assessment</option>
                @foreach ($assessmentTypes as $tKey => $tLabel)
                    <option value="{{ $tKey }}" @selected($selectedAssessmentType === $tKey)>{{ $tLabel }}</option>
                @endforeach
            </select>

            <x-primary-button class="text-xs">Terapkan Filter</x-primary-button>
        </form>
    </x-ui.card>

    @if (! $selectedClass || ! $analytics)
        <x-ui.card>
            <x-ui.empty-state
                title="Belum ada data praktikum untuk dianalisis"
                description="Buat kelas praktikum, input nilai, dan konfigurasi bobot terlebih dahulu."
                actionLabel="Kelola Kelas"
                :actionHref="route('practicum.classes')"
            />
        </x-ui.card>
    @else
        @php $stats = $analytics['class_stats']; @endphp

        {{-- Statistik Kelas Strip --}}
        <div class="grid grid-cols-2 divide-y divide-line rounded-lg border border-line bg-surface sm:grid-cols-4 sm:divide-x sm:divide-y-0">
            <div class="p-4">
                <p class="text-xs font-medium text-secondary">Rata-rata Kelas</p>
                <p class="mt-1 text-xl font-semibold tabular-nums text-ink">{{ $stats['mean'] !== null ? number_format($stats['mean'], 2) : '-' }}</p>
                @if ($stats['adjusted_mean'] !== null)
                    <p class="mt-0.5 text-xs tabular-nums text-accent">Sesudah katrol: {{ number_format($stats['adjusted_mean'], 2) }}</p>
                @else
                    <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $stats['count'] }} praktikan lengkap</p>
                @endif
            </div>

            <div class="p-4">
                <p class="text-xs font-medium text-secondary">Median</p>
                <p class="mt-1 text-xl font-semibold tabular-nums text-ink">{{ $stats['median'] !== null ? number_format($stats['median'], 2) : '-' }}</p>
                @if ($stats['adjusted_median'] !== null)
                    <p class="mt-0.5 text-xs tabular-nums text-accent">Sesudah katrol: {{ number_format($stats['adjusted_median'], 2) }}</p>
                @endif
            </div>

            <div class="p-4">
                <p class="text-xs font-medium text-secondary">Tertinggi / Terendah</p>
                <p class="mt-1 text-xl font-semibold tabular-nums text-ink">
                    {{ $stats['max'] !== null ? number_format($stats['max'], 2) : '-' }}
                    <span class="font-normal text-muted">/</span>
                    {{ $stats['min'] !== null ? number_format($stats['min'], 2) : '-' }}
                </p>
                @if ($stats['adjusted_max'] !== null)
                    <p class="mt-0.5 text-xs tabular-nums text-accent">Katrol: {{ number_format($stats['adjusted_max'], 2) }} / {{ number_format($stats['adjusted_min'], 2) }}</p>
                @endif
            </div>

            <div class="p-4">
                <p class="text-xs font-medium text-secondary">Modul Tertinggi / Terendah</p>
                <p class="mt-1 truncate text-xs font-medium text-ink">
                    Tertinggi: {{ $analytics['highest_module'] ? $analytics['highest_module']['module']->name . ' (' . number_format($analytics['highest_module']['mean'], 2) . ')' : '-' }}
                </p>
                <p class="mt-1 truncate text-xs text-secondary">
                    Terendah: {{ $analytics['lowest_module'] ? $analytics['lowest_module']['module']->name . ' (' . number_format($analytics['lowest_module']['mean'], 2) . ')' : '-' }}
                </p>
            </div>
        </div>

        {{-- Grafik Minimalis (Chart.js) --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Distribusi Nilai Akhir</h2>
                <p class="mt-0.5 text-xs text-secondary">Sebaran jumlah praktikan per rentang nilai.</p>
                <div class="mt-4 h-56">
                    <canvas id="distributionChart"></canvas>
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Rata-rata per Assessment</h2>
                <p class="mt-0.5 text-xs text-secondary">Performa rata-rata komponen sesuai filter.</p>
                <div class="mt-4 h-56">
                    <canvas id="assessmentChart"></canvas>
                </div>
            </x-ui.card>
        </div>

        {{-- Ranking & Nilai Belum Lengkap --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <x-ui.card padding="p-0">
                    <div class="border-b border-line px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Ranking Praktikan</h2>
                    </div>
                    <div class="p-5">
                        @if ($analytics['rankings']->isEmpty())
                            <p class="text-xs text-secondary">Belum ada data ranking.</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-line text-sm">
                                    <thead>
                                        <tr class="text-left text-xs font-medium text-secondary">
                                            <th class="pb-2 pr-3">Rank Asli</th>
                                            @if ($stats['adjusted_mean'] !== null)
                                                <th class="px-3 pb-2">Rank Katrol</th>
                                            @endif
                                            <th class="px-3 pb-2">NIM</th>
                                            <th class="px-3 pb-2">Nama Lengkap</th>
                                            <th class="px-3 pb-2 text-right">Nilai Asli</th>
                                            @if ($stats['adjusted_mean'] !== null)
                                                <th class="pl-3 pb-2 text-right">Nilai Katrol</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($analytics['rankings'] as $row)
                                            <tr>
                                                <td class="py-2 pr-3 font-mono text-xs font-semibold tabular-nums text-ink">{{ $row['original_rank'] ?? '-' }}</td>
                                                @if ($stats['adjusted_mean'] !== null)
                                                    <td class="px-3 py-2 font-mono text-xs tabular-nums text-accent">{{ $row['adjusted_rank'] ?? '-' }}</td>
                                                @endif
                                                <td class="px-3 py-2 font-mono text-xs tabular-nums text-secondary">{{ $row['enrollment']->practicant->nim }}</td>
                                                <td class="px-3 py-2 font-medium text-ink">{{ $row['enrollment']->practicant->full_name }}</td>
                                                <td class="px-3 py-2 text-right font-mono text-xs tabular-nums text-ink">{{ $row['original_score'] !== null ? number_format($row['original_score'], 2) : '-' }}</td>
                                                @if ($stats['adjusted_mean'] !== null)
                                                    <td class="py-2 pl-3 text-right font-mono text-xs font-semibold tabular-nums text-accent">{{ $row['adjusted_score'] !== null ? number_format($row['adjusted_score'], 2) : '-' }}</td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            </div>

            <div class="space-y-6">
                <x-ui.card padding="p-0">
                    <div class="border-b border-line px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Praktikan Nilai Belum Lengkap ({{ $analytics['incomplete_practicants']->count() }})</h2>
                    </div>
                    <div class="p-5">
                        @if ($analytics['incomplete_practicants']->isEmpty())
                            <p class="text-xs text-success">Seluruh praktikan aktif sudah lengkap.</p>
                        @else
                            <ul class="divide-y divide-line text-xs">
                                @foreach ($analytics['incomplete_practicants'] as $inc)
                                    <li class="py-2 first:pt-0 last:pb-0">
                                        <p class="font-medium text-ink">{{ $inc['enrollment']->practicant->nim }} — {{ $inc['enrollment']->practicant->full_name }}</p>
                                        <p class="mt-0.5 text-warning">{{ implode(', ', $inc['missing_components']) ?: 'Belum ada konfigurasi bobot' }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </x-ui.card>

                <x-ui.card padding="p-0">
                    <div class="border-b border-line px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Perbandingan Antarkelas</h2>
                    </div>
                    <div class="p-5">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-xs">
                                <thead>
                                    <tr class="text-left font-medium text-secondary">
                                        <th class="pb-2 pr-2">Kelas</th>
                                        <th class="px-2 pb-2 text-right">Mean</th>
                                        <th class="px-2 pb-2 text-right">Median</th>
                                        <th class="pl-2 pb-2 text-right">Min/Max</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($analytics['class_comparison'] as $cmp)
                                        <tr>
                                            <td class="py-2 pr-2 font-medium text-ink">{{ $cmp['class']->name }}</td>
                                            <td class="px-2 py-2 text-right font-mono tabular-nums">{{ $cmp['mean'] !== null ? number_format($cmp['mean'], 2) : '-' }}</td>
                                            <td class="px-2 py-2 text-right font-mono tabular-nums">{{ $cmp['median'] !== null ? number_format($cmp['median'], 2) : '-' }}</td>
                                            <td class="py-2 pl-2 text-right font-mono tabular-nums text-secondary">
                                                {{ $cmp['min'] !== null ? number_format($cmp['min'], 1) : '-' }} / {{ $cmp['max'] !== null ? number_format($cmp['max'], 1) : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (!window.Chart) return;
                const charts = [];
                const palette = () => {
                    const isDark = document.documentElement.classList.contains('dark');
                    return {
                        barColor: isDark ? '#8196B2' : '#465B78',
                        gridColor: isDark ? '#30363D' : '#E5E7EB',
                        textColor: isDark ? '#A1A7AE' : '#6B7280',
                    };
                };

                const p = palette();

                const distCtx = document.getElementById('distributionChart');
                if (distCtx) {
                    charts.push(new window.Chart(distCtx, {
                        type: 'bar',
                        data: {
                            labels: @js(array_keys($analytics['distribution'])),
                            datasets: [{
                                label: 'Jumlah Praktikan',
                                data: @js(array_values($analytics['distribution'])),
                                backgroundColor: p.barColor,
                                borderRadius: 4,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { grid: { display: false }, ticks: { color: p.textColor, font: { size: 11 } } },
                                y: { beginAtZero: true, ticks: { precision: 0, color: p.textColor, font: { size: 11 } }, grid: { color: p.gridColor } }
                            }
                        }
                    }));
                }

                const assessCtx = document.getElementById('assessmentChart');
                if (assessCtx) {
                    charts.push(new window.Chart(assessCtx, {
                        type: 'bar',
                        data: {
                            labels: @js($analytics['assessment_stats']->map(fn ($s) => $s['assessment']->name)->values()),
                            datasets: [{
                                label: 'Rata-rata',
                                data: @js($analytics['assessment_stats']->map(fn ($s) => $s['mean'] ?? 0)->values()),
                                backgroundColor: p.barColor,
                                borderRadius: 4,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { grid: { display: false }, ticks: { color: p.textColor, font: { size: 11 } } },
                                y: { beginAtZero: true, max: 100, ticks: { color: p.textColor, font: { size: 11 } }, grid: { color: p.gridColor } }
                            }
                        }
                    }));
                }

                window.addEventListener('studora-theme-changed', () => {
                    const next = palette();
                    charts.forEach((chart) => {
                        chart.data.datasets.forEach((ds) => { ds.backgroundColor = next.barColor; });
                        chart.options.scales.x.ticks.color = next.textColor;
                        chart.options.scales.y.ticks.color = next.textColor;
                        chart.options.scales.y.grid.color = next.gridColor;
                        chart.update();
                    });
                });
            });
        </script>
    @endif
</x-app-layout>
