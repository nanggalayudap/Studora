<div class="space-y-6">
    <div class="grid grid-cols-1 divide-y divide-line rounded-lg border border-line bg-surface sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4">
        <div class="p-4">
            <p class="text-xs font-medium text-secondary">IPK Saat Ini</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-ink">{{ $simulation['current_ipk'] !== null ? number_format($simulation['current_ipk'], 2) : '-' }}</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $simulation['current_credits'] }} SKS final tercatat</p>
        </div>

        <div class="p-4">
            <p class="text-xs font-medium text-secondary">Simulasi IPS Mendatang</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-ink">{{ $simulation['planned_ips'] !== null ? number_format($simulation['planned_ips'], 2) : '-' }}</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">{{ $simulation['planned_credits'] }} SKS simulasi</p>
        </div>

        <div class="p-4">
            <p class="text-xs font-medium text-secondary">Proyeksi IPK Akhir</p>
            <p class="mt-1 text-xl font-semibold tabular-nums text-accent">{{ $simulation['projected_ipk'] !== null ? number_format($simulation['projected_ipk'], 2) : '-' }}</p>
            <p class="mt-0.5 text-xs tabular-nums text-muted">Total {{ $simulation['current_credits'] + $simulation['planned_credits'] }} SKS</p>
        </div>

        <div class="p-4">
            <p class="text-xs font-medium text-secondary">IPS Minimal Dibutuhkan</p>
            <p class="mt-1 text-xl font-semibold tabular-nums {{ $simulation['feasibility'] === 'impossible_above_max' ? 'text-danger' : 'text-ink' }}">
                {{ $simulation['required_average_ips'] !== null ? number_format(max(0, $simulation['required_average_ips']), 2) : '-' }}
            </p>
            <p class="mt-0.5 text-xs text-muted">
                {{ match ($simulation['feasibility']) {
                    'already_guaranteed' => 'Target sudah terlampaui IPK saat ini',
                    'impossible_above_max' => 'Melebihi batas maksimum (' . number_format($maxGradePoint, 2) . ')',
                    'achievable' => 'Dapat dicapai dengan SKS rencana ini',
                    default => 'Masukkan minimal 1 SKS simulasi',
                } }}
            </p>
        </div>
    </div>

    <x-ui.card padding="p-0">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-ink">Simulasi Kombinasi Mata Kuliah Mendatang</h2>
                <p class="text-xs text-secondary">
                    Estimasi deterministik oleh Laravel; tidak mengubah data akademik.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <label class="text-xs font-medium text-secondary">
                    Uji Target IPK:
                    <input type="number" step="0.01" min="0" max="{{ $maxGradePoint }}" wire:model.live="targetGpa"
                           class="ms-1.5 h-8 w-20 text-xs tabular-nums">
                </label>
                <x-secondary-button type="button" wire:click="addRow" class="h-8 text-xs">+ Tambah Baris</x-secondary-button>
            </div>
        </div>

        <div class="overflow-x-auto p-5">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead>
                    <tr class="text-left text-xs font-medium text-secondary">
                        <th class="pb-2.5 pr-3">Nama Mata Kuliah / Skenario</th>
                        <th class="px-3 pb-2.5">SKS</th>
                        <th class="px-3 pb-2.5">Target Bobot / Nilai</th>
                        <th class="pb-2.5 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($plannedCourses as $index => $row)
                        <tr wire:key="sim-row-{{ $index }}">
                            <td class="py-2 pr-3">
                                <input type="text" wire:model.live="plannedCourses.{{ $index }}.name" class="h-8 w-full text-sm">
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" min="1" max="12" wire:model.live="plannedCourses.{{ $index }}.credits" class="h-8 w-20 text-sm tabular-nums">
                            </td>
                            <td class="px-3 py-2">
                                <select wire:model.live="plannedCourses.{{ $index }}.grade_point" class="h-8 w-44 text-sm">
                                    @foreach ($gradeOptions as $option)
                                        <option value="{{ number_format((float) $option->grade_point, 2, '.', '') }}">
                                            {{ $option->letter_grade }} ({{ number_format((float) $option->grade_point, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 pl-3 text-right">
                                <button type="button" wire:click="removeRow({{ $index }})" class="text-xs font-medium text-danger hover:underline">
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
