<x-app-layout title="Konfigurasi Bobot & Finalisasi Nilai">
    <x-slot name="header">
        <x-ui.page-header
            title="Bobot &amp; Nilai Akhir"
            subtitle="Langkah mudah: isi persentase tiap komponen sampai total tepat 100%, simpan, lalu klik Finalisasi jika semua nilai wajib terisi."
        >
            @if ($selectedClass)
                <x-slot name="actions">
                    <a href="{{ route('practicum.scores', ['class_id' => $selectedClass->id]) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                        Input Nilai
                    </a>
                    <a href="{{ route('practicum.adjustments', ['class_id' => $selectedClass->id]) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                        Simulasi Katrol &rarr;
                    </a>
                </x-slot>
            @endif
        </x-ui.page-header>
    </x-slot>

    @if (session('status'))
        <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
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

    <x-ui.card padding="p-4">
        <form method="GET" action="{{ route('practicum.grading') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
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
                description="Buat kelas dan assessment terlebih dahulu sebelum mengatur bobot nilai akhir."
                actionLabel="Kelola Kelas"
                :actionHref="route('practicum.classes')"
            />
        </x-ui.card>
    @else
        @php
            $activeConfig = $computed['configuration'];
            $existingWeights = $activeConfig ? $activeConfig->weights->pluck('weight', 'assessment_id')->toArray() : [];
            $initialWeights = [];
            foreach ($eligibleAssessments as $a) {
                $initialWeights[$a->id] = (float) ($existingWeights[$a->id] ?? 0);
            }
        @endphp

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Form Bobot Berversi --}}
            <div class="space-y-6">
                <x-ui.card x-data="{
                    weights: @js($initialWeights),
                    get total() {
                        return Object.values(this.weights).reduce((sum, val) => sum + (parseFloat(val) || 0), 0);
                    },
                    get isExactHundred() {
                        return Math.abs(this.total - 100) <= 0.01;
                    }
                }">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Simpan Versi Bobot Baru</h2>
                            <p class="mt-0.5 text-xs text-secondary">Perubahan bobot membuat versi baru tanpa merusak snapshot nilai final lama.</p>
                        </div>
                    </div>

                    @if ($eligibleAssessments->isEmpty())
                        <div class="mt-4">
                            <x-ui.empty-state
                                title="Belum ada assessment nilai akhir"
                                description="Tambahkan assessment yang ditandai ikut perhitungan nilai akhir."
                                actionLabel="Kelola Assessment"
                                :actionHref="route('practicum.modules', ['class_id' => $selectedClass->id])"
                            />
                        </div>
                    @else
                        <form method="POST" action="{{ route('practicum.grading.store', $selectedClass) }}" class="mt-4 space-y-4">
                            @csrf
                            <div>
                                <x-input-label for="config_name" value="Nama Konfigurasi" />
                                <x-text-input id="config_name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $activeConfig?->name ?? 'Konfigurasi Standar')" required />
                            </div>

                            <div class="divide-y divide-line rounded-md border border-line">
                                @foreach ($eligibleAssessments as $assessment)
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium text-ink">{{ $assessment->name }}</p>
                                            <p class="text-[11px] text-muted">{{ $assessment->typeLabel() }}</p>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <input type="number" step="0.01" min="0" max="100"
                                                   name="weights[{{ $assessment->id }}]"
                                                   x-model.number="weights[{{ $assessment->id }}]"
                                                   class="h-8 w-20 text-right font-mono text-xs tabular-nums">
                                            <span class="text-xs text-secondary">%</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="flex items-center justify-between rounded-md border border-line bg-subtle/50 px-3 py-2 text-xs">
                                <span class="font-medium text-secondary">Total Bobot Real-time</span>
                                <span class="font-mono font-semibold tabular-nums" :class="isExactHundred ? 'text-success' : 'text-warning'">
                                    <span x-text="total.toFixed(2)"></span>%
                                </span>
                            </div>

                            <p x-show="!isExactHundred" x-cloak class="text-[11px] text-warning">
                                Catatan: Total bobot harus tepat 100.00% sebelum nilai akhir dapat difinalisasi.
                            </p>

                            <x-primary-button class="w-full">Simpan Versi Baru</x-primary-button>
                        </form>
                    @endif
                </x-ui.card>

                {{-- Riwayat Versi Konfigurasi --}}
                <x-ui.card padding="p-0">
                    <div class="border-b border-line px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Riwayat Versi Konfigurasi</h2>
                    </div>
                    <div class="p-5">
                        @if ($selectedClass->gradeConfigurations->isEmpty())
                            <p class="text-xs text-secondary">Belum ada konfigurasi bobot tersimpan.</p>
                        @else
                            <div class="divide-y divide-line">
                                @foreach ($selectedClass->gradeConfigurations as $cfg)
                                    <div class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0 text-xs">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="font-medium text-ink">{{ $cfg->name }} (v{{ $cfg->version }})</span>
                                                @if ($cfg->is_active)
                                                    <x-ui.badge variant="success">Aktif</x-ui.badge>
                                                @endif
                                            </div>
                                            <p class="mt-0.5 tabular-nums text-muted">Total {{ number_format($cfg->total_weight, 2) }}%</p>
                                        </div>
                                        @unless ($cfg->is_active)
                                            <form method="POST" action="{{ route('practicum.grading.activate', $cfg) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-xs font-medium text-accent hover:underline">Aktifkan</button>
                                            </form>
                                        @endunless
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            </div>

            {{-- Preview & Finalisasi Nilai Akhir --}}
            <div class="space-y-4 lg:col-span-2">
                @if ($activeConfig)
                    <x-ui.card>
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm font-semibold text-ink">Finalisasi Nilai Akhir — {{ $activeConfig->name }} (v{{ $activeConfig->version }})</h2>
                                    <x-ui.badge :variant="$computed['is_weight_valid'] ? 'success' : 'warning'">
                                        Total {{ number_format($activeConfig->total_weight, 2) }}%
                                    </x-ui.badge>
                                </div>
                                <p class="mt-1 text-xs text-secondary">
                                    Rumus: &Sigma;(S<sub>i</sub> &times; W<sub>i</sub>) / 100. Nilai kosong tidak dianggap 0 dan memblokir finalisasi.
                                </p>
                            </div>

                            <form method="POST" action="{{ route('practicum.grading.finalize', $selectedClass) }}"
                                  class="flex flex-wrap items-center gap-2"
                                  onsubmit="return confirm('Finalisasi snapshot nilai akhir untuk seluruh praktikan kelas ini?');">
                                @csrf
                                <input type="hidden" name="grade_configuration_id" value="{{ $activeConfig->id }}">
                                <select name="grade_scale_id" class="h-8 text-xs">
                                    <option value="">Tanpa konversi huruf</option>
                                    @foreach ($gradeScales as $scale)
                                        <option value="{{ $scale->id }}" @selected($scale->is_default)>{{ $scale->name }}</option>
                                    @endforeach
                                </select>
                                <x-primary-button class="h-8 text-xs" :disabled="! $computed['can_finalize']">
                                    Finalisasi Nilai
                                </x-primary-button>
                            </form>
                        </div>

                        @if ($computed['incomplete_count'] > 0)
                            <div class="mt-3 border-t border-line pt-3 text-xs text-warning">
                                Masih ada <strong>{{ $computed['incomplete_count'] }}</strong> praktikan dengan komponen wajib/berbobot yang belum lengkap. Lengkapi di menu Input Nilai sebelum finalisasi.
                            </div>
                        @endif
                    </x-ui.card>
                @endif

                <x-ui.card padding="p-0">
                    <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                        <h3 class="text-sm font-semibold text-ink">Pratinjau &amp; Snapshot Nilai Akhir</h3>
                        <span class="text-xs tabular-nums text-secondary">{{ $computed['rows']->count() }} praktikan aktif</span>
                    </div>

                    <div class="p-5">
                        @if ($computed['rows']->isEmpty())
                            <x-ui.empty-state
                                title="Belum ada praktikan aktif di kelas ini"
                                description="Daftarkan praktikan pada kelas ini untuk menghitung nilai akhir."
                                actionLabel="Kelola Praktikan Kelas"
                                :actionHref="route('practicum.classes.show', $selectedClass)"
                            />
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-line text-sm">
                                    <thead>
                                        <tr class="text-left text-xs font-medium text-secondary">
                                            <th class="pb-2.5 pr-3">NIM</th>
                                            <th class="px-3 pb-2.5">Nama Lengkap</th>
                                            <th class="px-3 pb-2.5 text-right">Kalkulasi Live</th>
                                            <th class="px-3 pb-2.5 text-right">Snapshot Final</th>
                                            <th class="px-3 pb-2.5 text-center">Huruf</th>
                                            <th class="pb-2.5 pl-3">Kelengkapan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($computed['rows'] as $row)
                                            @php $snap = $row['finalized_grade']; @endphp
                                            <tr class="hover:bg-subtle/40">
                                                <td class="py-2.5 pr-3 font-mono text-xs tabular-nums text-secondary">{{ $row['enrollment']->practicant->nim }}</td>
                                                <td class="px-3 py-2.5 font-medium text-ink">{{ $row['enrollment']->practicant->full_name }}</td>
                                                <td class="px-3 py-2.5 text-right font-mono text-xs tabular-nums text-ink">
                                                    {{ $row['raw_score'] !== null ? number_format($row['raw_score'], 2) : '-' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-right font-mono text-xs font-semibold tabular-nums text-accent">
                                                    {{ $snap ? number_format($snap->raw_final_score, 2) : '-' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-center font-medium text-ink">
                                                    {{ $snap?->letter_grade ?? '-' }}
                                                </td>
                                                <td class="py-2.5 pl-3 text-xs">
                                                    @if ($row['is_complete'])
                                                        <x-ui.badge variant="success">Lengkap</x-ui.badge>
                                                    @else
                                                        <span class="text-warning">Kosong: {{ implode(', ', $row['missing_components']) ?: 'Bobot belum diatur' }}</span>
                                                    @endif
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
        </div>
    @endif
</x-app-layout>
