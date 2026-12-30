<x-app-layout title="Input Nilai Praktikum">
    <x-slot name="header">
        <x-ui.page-header
            title="Input Nilai Praktikum"
            subtitle="Pilih kelas di bawah, lalu langsung ketik angka di tabel (otomatis tersimpan). Kotak kosong berarti belum dinilai, bukan angka 0."
        >
            @if ($selectedClass)
                <x-slot name="actions">
                    <a href="{{ route('practicum.classes.show', $selectedClass) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                        Daftar Praktikan
                    </a>
                    <a href="{{ route('practicum.modules', ['class_id' => $selectedClass->id]) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                        Kelola Assessment
                    </a>
                </x-slot>
            @endif
        </x-ui.page-header>
    </x-slot>

    <x-ui.card padding="p-4">
        <form method="GET" action="{{ route('practicum.scores') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <label for="class_id" class="text-xs font-medium text-secondary">Pilih Kelas:</label>
            <select id="class_id" name="class_id" onchange="this.form.submit()" class="h-9 max-w-md flex-1">
                @foreach ($classes as $cls)
                    <option value="{{ $cls->id }}" @selected($selectedClass?->id === $cls->id)>
                        {{ $cls->name }} — {{ $cls->subject->name }} ({{ $cls->subject->period->name }})
                    </option>
                @endforeach
            </select>
        </form>
    </x-ui.card>

    @if (! $selectedClass)
        <x-ui.card>
            <x-ui.empty-state
                title="Belum ada kelas praktikum"
                description="Buat kelas praktikum, daftarkan praktikan, dan tambahkan komponen assessment terlebih dahulu."
                actionLabel="Kelola Kelas"
                :actionHref="route('practicum.classes')"
            />
        </x-ui.card>
    @else
        <livewire:practicum.score-matrix :class-id="$selectedClass->id" :key="'score-matrix-' . $selectedClass->id" />

        {{-- Log Perubahan Nilai --}}
        <x-ui.card padding="p-0">
            <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                <div>
                    <h2 class="text-sm font-semibold text-ink">Riwayat Perubahan Nilai Terbaru</h2>
                    <p class="text-xs text-secondary">Audit trail perubahan nilai (nilai lama, nilai baru, waktu, dan alasan).</p>
                </div>
            </div>

            <div class="p-5">
                @if ($recentLogs->isEmpty())
                    <p class="text-xs text-secondary">Belum ada perubahan nilai yang tercatat pada kelas ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line text-xs">
                            <thead>
                                <tr class="text-left font-medium text-secondary">
                                    <th class="pb-2 pr-3">Waktu</th>
                                    <th class="px-3 pb-2">Praktikan</th>
                                    <th class="px-3 pb-2">Assessment</th>
                                    <th class="px-3 pb-2 text-right">Lama</th>
                                    <th class="px-3 pb-2 text-right">Baru</th>
                                    <th class="pb-2 pl-3">Alasan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($recentLogs as $log)
                                    <tr>
                                        <td class="py-2 pr-3 tabular-nums text-muted">{{ \App\Support\Formatters::dateTime($log->changed_at) }}</td>
                                        <td class="px-3 py-2 text-ink">
                                            <span class="font-mono text-secondary">{{ $log->assessmentScore->enrollment->practicant->nim }}</span>
                                            &bull; {{ $log->assessmentScore->enrollment->practicant->full_name }}
                                        </td>
                                        <td class="px-3 py-2 text-secondary">{{ $log->assessmentScore->assessment->name }}</td>
                                        <td class="px-3 py-2 text-right font-mono tabular-nums text-secondary">
                                            {{ $log->old_score !== null ? number_format($log->old_score, 2) : 'kosong' }}
                                        </td>
                                        <td class="px-3 py-2 text-right font-mono font-medium tabular-nums text-ink">
                                            {{ $log->new_score !== null ? number_format($log->new_score, 2) : 'kosong' }}
                                        </td>
                                        <td class="py-2 pl-3 text-secondary">{{ $log->reason ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </x-ui.card>
    @endif
</x-app-layout>
