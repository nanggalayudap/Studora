<x-app-layout title="Penyesuaian Nilai / Simulasi Katrol">
    <x-slot name="header">
        <x-ui.page-header
            title="Katrol / Penyesuaian Nilai"
            subtitle="Uji penambahan nilai secara adil tanpa merusak nilai asli. Klik Simulasi dulu untuk melihat hasil sebelum menekan Terapkan."
        >
            @if ($selectedClass)
                <x-slot name="actions">
                    <a href="{{ route('practicum.grading', ['class_id' => $selectedClass->id]) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                        Bobot &amp; Finalisasi
                    </a>
                    <a href="{{ route('practicum.exports', ['class_id' => $selectedClass->id, 'report_type' => 'adjustment_comparison']) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                        Export Perbandingan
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
        <form method="GET" action="{{ route('practicum.adjustments') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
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
                description="Buat kelas dan atur konfigurasi bobot nilai terlebih dahulu."
                actionLabel="Kelola Kelas"
                :actionHref="route('practicum.classes')"
            />
        </x-ui.card>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Form Simulasi --}}
            <div class="space-y-6">
                <x-ui.card>
                    <h2 class="text-sm font-semibold text-ink">Buat Simulasi Penyesuaian</h2>
                    <p class="mt-0.5 text-xs text-secondary">Nilai asli pada tabel nilai &amp; finalisasi tidak akan pernah ditimpa.</p>

                    <form method="POST" action="{{ route('practicum.adjustments.simulate', $selectedClass) }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <x-input-label for="method" value="Metode Katrol" />
                            <select id="method" name="method" class="mt-1 block h-9 w-full">
                                <option value="proportional" @selected(old('method', 'proportional') === 'proportional')>Proportional Capped: N + K &times; (1 - N/100)</option>
                                <option value="fixed" @selected(old('method') === 'fixed')>Fixed Adjustment: N + K (maks 100)</option>
                            </select>
                        </div>

                        <div>
                            <x-input-label for="parameter_value" value="Parameter K (0 – 100)" />
                            <x-text-input id="parameter_value" name="parameter_value" type="number" step="0.01" min="0" max="100" class="mt-1 block w-full tabular-nums" :value="old('parameter_value', 15)" required />
                        </div>

                        <div>
                            <x-input-label for="reason" value="Alasan / Catatan Kebijakan" />
                            <textarea id="reason" name="reason" rows="2" class="mt-1 block w-full" placeholder="Penyesuaian sesuai persetujuan koordinator praktikum...">{{ old('reason') }}</textarea>
                        </div>

                        <x-primary-button class="w-full">Jalankan Simulasi</x-primary-button>
                    </form>
                </x-ui.card>

                <x-ui.card padding="p-0">
                    <div class="border-b border-line px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Riwayat Simulasi &amp; Penerapan</h2>
                    </div>
                    <div class="p-5">
                        @if ($runs->isEmpty())
                            <p class="text-xs text-secondary">Belum ada simulasi penyesuaian untuk kelas ini.</p>
                        @else
                            <div class="divide-y divide-line">
                                @foreach ($runs as $run)
                                    <a href="{{ route('practicum.adjustments', ['class_id' => $selectedClass->id, 'run_id' => $run->id]) }}"
                                       class="block py-2.5 first:pt-0 last:pb-0 transition-colors hover:text-accent {{ $selectedRun?->id === $run->id ? 'font-semibold text-ink' : 'text-secondary' }}">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span>{{ $run->methodLabel() }} (K={{ number_format($run->parameter_value, 2) }})</span>
                                            <x-ui.badge :variant="$run->status === 'applied' ? 'success' : 'neutral'">
                                                {{ $run->statusLabel() }}
                                            </x-ui.badge>
                                        </div>
                                        <p class="mt-0.5 text-[11px] tabular-nums text-muted">{{ \App\Support\Formatters::dateTime($run->created_at) }}</p>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            </div>

            {{-- Perbandingan Sebelum & Sesudah --}}
            <div class="lg:col-span-2">
                <x-ui.card padding="p-0">
                    <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-ink">Perbandingan Nilai Asli vs Penyesuaian</h2>
                            @if ($selectedRun)
                                <p class="text-xs text-secondary">
                                    {{ $selectedRun->methodLabel() }} &bull; Parameter: <strong class="tabular-nums text-ink">{{ number_format($selectedRun->parameter_value, 2) }}</strong>
                                    @if ($selectedRun->reason) &bull; {{ $selectedRun->reason }} @endif
                                </p>
                            @endif
                        </div>

                        @if ($selectedRun && $selectedRun->status !== 'applied')
                            <form method="POST" action="{{ route('practicum.adjustments.apply', $selectedRun) }}" onsubmit="return confirm('Terapkan hasil penyesuaian ini? Nilai asli tidak akan ditimpa.');">
                                @csrf
                                @method('PATCH')
                                <x-primary-button class="h-8 text-xs">Terapkan Penyesuaian</x-primary-button>
                            </form>
                        @elseif ($selectedRun && $selectedRun->status === 'applied')
                            <x-ui.badge variant="success">Diterapkan {{ \App\Support\Formatters::dateTime($selectedRun->applied_at) }}</x-ui.badge>
                        @endif
                    </div>

                    <div class="p-5">
                        @if (! $selectedRun)
                            <x-ui.empty-state
                                title="Belum ada simulasi dipilih"
                                description="Jalankan simulasi katrol di samping untuk melihat perbandingan sebelum dan sesudah penyesuaian."
                            />
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-line text-sm">
                                    <thead>
                                        <tr class="text-left text-xs font-medium text-secondary">
                                            <th class="pb-2.5 pr-3">NIM</th>
                                            <th class="px-3 pb-2.5">Nama Lengkap</th>
                                            <th class="px-3 pb-2.5 text-right">Nilai Asli</th>
                                            <th class="px-3 pb-2.5">Metode</th>
                                            <th class="px-3 pb-2.5 text-right">Param (K)</th>
                                            <th class="px-3 pb-2.5 text-right">Nilai Penyesuaian</th>
                                            <th class="pb-2.5 pl-3 text-right">Selisih</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($sortedResults as $res)
                                            @php $diff = round((float) $res->adjusted_score - (float) $res->original_score, 2); @endphp
                                            <tr class="hover:bg-subtle/40">
                                                <td class="py-2.5 pr-3 font-mono text-xs tabular-nums text-secondary">{{ $res->enrollment->practicant->nim }}</td>
                                                <td class="px-3 py-2.5 font-medium text-ink">{{ $res->enrollment->practicant->full_name }}</td>
                                                <td class="px-3 py-2.5 text-right font-mono text-xs tabular-nums text-secondary">{{ number_format($res->original_score, 2) }}</td>
                                                <td class="px-3 py-2.5 text-xs text-secondary">{{ ucfirst($selectedRun->method) }}</td>
                                                <td class="px-3 py-2.5 text-right font-mono text-xs tabular-nums text-secondary">{{ number_format($selectedRun->parameter_value, 2) }}</td>
                                                <td class="px-3 py-2.5 text-right font-mono text-xs font-semibold tabular-nums text-ink">{{ number_format($res->adjusted_score, 2) }}</td>
                                                <td class="py-2.5 pl-3 text-right font-mono text-xs tabular-nums text-success">+{{ number_format($diff, 2) }}</td>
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
