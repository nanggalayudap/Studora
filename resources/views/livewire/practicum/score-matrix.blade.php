<div class="space-y-4">
    {{-- Status & Filter Bar --}}
    <x-ui.card padding="p-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2.5">
                <input type="search" wire:model.live.debounce.250ms="search" placeholder="Cari NIM atau nama..." class="h-9 w-56 text-xs">

                <select wire:model.live="moduleFilter" class="h-9 text-xs">
                    <option value="">Semua Modul</option>
                    @foreach ($modules as $mod)
                        <option value="{{ $mod->id }}">Modul {{ $mod->module_number }}: {{ $mod->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="completionFilter" class="h-9 text-xs">
                    <option value="all">Semua Praktikan</option>
                    <option value="incomplete">Nilai Belum Lengkap</option>
                    <option value="complete">Nilai Lengkap</option>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="tabular-nums text-secondary">
                    Terisi: <strong class="font-medium text-ink">{{ $completionStats['filled'] }}/{{ $completionStats['expected'] }}</strong>
                    @if ($completionStats['incomplete'] > 0)
                        <span class="text-warning">({{ $completionStats['incomplete'] }} kosong)</span>
                    @endif
                </span>

                @if ($dirtyCount > 0)
                    <x-ui.badge variant="warning">{{ $dirtyCount }} perubahan belum tersimpan</x-ui.badge>
                @endif
            </div>
        </div>
    </x-ui.card>

    @if ($statusMessage)
        <x-ui.alert type="success">{{ $statusMessage }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert type="danger">
            <ul class="list-disc space-y-1 ps-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($enrollments->isEmpty() || $assessments->isEmpty())
        <x-ui.card>
            <x-ui.empty-state
                title="Matriks nilai belum siap diisi"
                description="Pastikan kelas memiliki minimal satu praktikan aktif dan satu komponen assessment aktif (atau sesuaikan filter di atas)."
            />
        </x-ui.card>
    @else
        <x-ui.card padding="p-0">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-subtle/60">
                        <tr class="text-left text-xs font-medium text-secondary">
                            <th class="sticky left-0 z-10 border-r border-line bg-surface px-4 py-2.5">Praktikan</th>
                            @foreach ($assessments as $assessment)
                                <th class="min-w-[120px] px-3 py-2.5 text-center">
                                    <span class="block font-semibold text-ink">{{ $assessment->name }}</span>
                                    <span class="block text-[11px] font-normal text-muted">
                                        {{ $assessment->typeLabel() }} &bull; Maks {{ number_format($assessment->max_score, 0) }}
                                    </span>
                                </th>
                            @endforeach
                            <th class="px-4 py-2.5 text-right">Kelengkapan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($enrollments as $enrollment)
                            @php
                                $filledRow = 0;
                                foreach ($assessments as $a) {
                                    if (trim((string) ($scores[$enrollment->id][$a->id] ?? '')) !== '') {
                                        $filledRow++;
                                    }
                                }
                                $isRowComplete = $filledRow === $assessments->count();
                            @endphp
                            <tr wire:key="row-{{ $enrollment->id }}" class="hover:bg-subtle/30">
                                <td class="sticky left-0 z-10 border-r border-line bg-surface px-4 py-2">
                                    <p class="font-mono text-xs tabular-nums text-secondary">{{ $enrollment->practicant->nim }}</p>
                                    <p class="max-w-[200px] truncate text-xs font-medium text-ink">{{ $enrollment->practicant->full_name }}</p>
                                </td>

                                @foreach ($assessments as $assessment)
                                    @php
                                        $cellKey = "scores.{$enrollment->id}.{$assessment->id}";
                                        $currentVal = trim((string) ($scores[$enrollment->id][$assessment->id] ?? ''));
                                        $originalVal = trim((string) ($originalScores[$enrollment->id][$assessment->id] ?? ''));
                                        $isDirtyCell = $currentVal !== $originalVal;
                                    @endphp
                                    <td class="px-2.5 py-2 text-center">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            max="{{ $assessment->max_score }}"
                                            wire:model.live.debounce.150ms="scores.{{ $enrollment->id }}.{{ $assessment->id }}"
                                            placeholder="—"
                                            class="h-8 w-24 text-center font-mono text-xs tabular-nums {{ $errors->has($cellKey) ? 'border-danger ring-1 ring-danger' : ($isDirtyCell ? 'border-warning' : '') }}"
                                        >
                                    </td>
                                @endforeach

                                <td class="px-4 py-2 text-right font-mono text-xs tabular-nums">
                                    <span class="{{ $isRowComplete ? 'text-success font-medium' : 'text-warning' }}">
                                        {{ $filledRow }}/{{ $assessments->count() }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-line bg-subtle/40 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 items-center gap-2">
                    <input type="text" wire:model="changeReason" placeholder="Alasan perubahan nilai (opsional untuk audit log)..." class="h-8 w-full max-w-md text-xs">
                </div>

                <div class="flex items-center gap-2">
                    @if ($dirtyCount > 0)
                        <x-secondary-button type="button" wire:click="discardChanges" class="h-8 text-xs">
                            Batalkan Perubahan
                        </x-secondary-button>
                    @endif
                    <x-primary-button type="button" wire:click="saveScores" wire:loading.attr="disabled" class="h-8 text-xs">
                        <span wire:loading.remove wire:target="saveScores">Simpan Perubahan</span>
                        <span wire:loading wire:target="saveScores">Menyimpan...</span>
                    </x-primary-button>
                </div>
            </div>
        </x-ui.card>
    @endif
</div>
