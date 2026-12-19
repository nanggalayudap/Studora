<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card
            label="IPK Saat Ini"
            :value="$simulation['current_ipk'] !== null ? number_format($simulation['current_ipk'], 2) : '-'"
            :hint="$simulation['current_credits'] . ' SKS final tercatat'"
            tone="indigo"
        />

        <x-ui.stat-card
            label="Simulasi IPS Mendatang"
            :value="$simulation['planned_ips'] !== null ? number_format($simulation['planned_ips'], 2) : '-'"
            :hint="$simulation['planned_credits'] . ' SKS simulasi'"
            tone="amber"
        />

        <x-ui.stat-card
            label="Proyeksi IPK Akhir"
            :value="$simulation['projected_ipk'] !== null ? number_format($simulation['projected_ipk'], 2) : '-'"
            :hint="'Total ' . ($simulation['current_credits'] + $simulation['planned_credits']) . ' SKS'"
            tone="emerald"
        />

        <x-ui.stat-card
            label="IPS Minimal Dibutuhkan"
            :value="$simulation['required_average_ips'] !== null ? number_format(max(0, $simulation['required_average_ips']), 2) : '-'"
            :hint="match ($simulation['feasibility']) {
                'already_guaranteed' => 'Target sudah terlampaui oleh IPK saat ini',
                'impossible_above_max' => 'Melebihi batas maksimum (' . number_format($maxGradePoint, 2) . ')',
                'achievable' => 'Dapat dicapai dengan rencana SKS ini',
                default => 'Masukkan minimal 1 SKS simulasi',
            }"
            :tone="$simulation['feasibility'] === 'impossible_above_max' ? 'rose' : 'indigo'"
        />
    </div>

    <x-ui.card>
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Simulasi Kombinasi Mata Kuliah Mendatang</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Hasil simulasi bersifat estimasi di memori (calculated by Laravel) dan tidak mengubah data akademik.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <label class="text-xs font-medium text-slate-600 dark:text-slate-300">
                    Uji Target IPK:
                    <input type="number" step="0.01" min="0" max="{{ $maxGradePoint }}" wire:model.live="targetGpa"
                           class="ms-1 w-24 rounded-lg border-slate-300 text-xs tabular-nums dark:border-slate-700 dark:bg-slate-950">
                </label>
                <button type="button" wire:click="addRow" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-indigo-600">
                    + Tambah Baris
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <th class="py-2 pr-3">Nama Mata Kuliah / Skenario</th>
                        <th class="py-2 px-3">SKS</th>
                        <th class="py-2 px-3">Target Bobot / Nilai</th>
                        <th class="py-2 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($plannedCourses as $index => $row)
                        <tr wire:key="sim-row-{{ $index }}">
                            <td class="py-2.5 pr-3">
                                <input type="text" wire:model.live="plannedCourses.{{ $index }}.name"
                                       class="w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950">
                            </td>
                            <td class="py-2.5 px-3">
                                <input type="number" min="1" max="12" wire:model.live="plannedCourses.{{ $index }}.credits"
                                       class="w-24 rounded-lg border-slate-300 text-sm tabular-nums dark:border-slate-700 dark:bg-slate-950">
                            </td>
                            <td class="py-2.5 px-3">
                                <select wire:model.live="plannedCourses.{{ $index }}.grade_point"
                                        class="w-48 rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950">
                                    @foreach ($gradeOptions as $option)
                                        <option value="{{ number_format((float) $option->grade_point, 2, '.', '') }}">
                                            {{ $option->letter_grade }} ({{ number_format((float) $option->grade_point, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2.5 pl-3 text-right">
                                <button type="button" wire:click="removeRow({{ $index }})"
                                        class="rounded px-2 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
