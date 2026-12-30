<x-app-layout :title="'Kelas ' . $practicumClass->name">
    <x-slot name="header">
        <x-ui.page-header
            :title="'Kelas ' . $practicumClass->name"
            :subtitle="$practicumClass->subject->name . ' • ' . $practicumClass->subject->period->name . ($practicumClass->schedule_text ? ' • ' . $practicumClass->schedule_text : '')"
        >
            <x-slot name="actions">
                <a href="{{ route('practicum.modules', ['class_id' => $practicumClass->id]) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-subtle">
                    Modul &amp; Assessment
                </a>
                <a href="{{ route('practicum.scores', ['class_id' => $practicumClass->id]) }}" class="inline-flex h-8 items-center rounded-md bg-accent px-3 text-xs font-medium text-white dark:text-[#111315] hover:bg-accent-hover">
                    Input Nilai
                </a>
            </x-slot>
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Panel Enrollment --}}
        <div class="space-y-6">
            @if ($availablePracticants->isNotEmpty())
                <x-ui.card>
                    <h2 class="text-sm font-semibold text-ink">Daftarkan Praktikan yang Ada</h2>
                    <p class="mt-0.5 text-xs text-secondary">Pilih dari master data praktikan (reuse lintas kelas/periode).</p>
                    <form method="POST" action="{{ route('practicum.classes.enroll-existing', $practicumClass) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <x-input-label for="practicant_id" value="Praktikan" />
                            <select id="practicant_id" name="practicant_id" required class="mt-1 block h-9 w-full">
                                @foreach ($availablePracticants as $p)
                                    <option value="{{ $p->id }}">{{ $p->nim }} — {{ $p->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-primary-button class="w-full">Daftarkan ke Kelas</x-primary-button>
                    </form>
                </x-ui.card>
            @endif

            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Tambah Praktikan Manual (Satuan)</h2>
                <p class="mt-0.5 text-xs text-secondary">Jika NIM sudah ada di master, data praktikan akan digunakan ulang.</p>
                <form method="POST" action="{{ route('practicum.classes.enroll-manual', $practicumClass) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <x-input-label for="nim" value="NIM" />
                        <x-text-input id="nim" name="nim" type="text" class="mt-1 block w-full font-mono uppercase" :value="old('nim')" required placeholder="24051214001" />
                    </div>
                    <div>
                        <x-input-label for="full_name" value="Nama Lengkap" />
                        <x-text-input id="full_name" name="full_name" type="text" class="mt-1 block w-full" :value="old('full_name')" required placeholder="Ahmad Pratama" />
                    </div>
                    <x-primary-button class="w-full">Tambah &amp; Enroll</x-primary-button>
                </form>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Input Massal Manual (Multi-Row)</h2>
                <p class="mt-0.5 text-xs text-secondary">Tempel daftar manual per baris dengan format <code class="rounded bg-subtle px-1 py-0.5 text-[11px]">NIM, Nama Lengkap</code> atau dipisah tab.</p>
                <form method="POST" action="{{ route('practicum.classes.bulk-enroll', $practicumClass) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <textarea name="bulk_rows" rows="5" required class="block w-full font-mono text-xs" placeholder="24051214001, Ahmad Pratama&#10;24051214002, Siti Nurhaliza">{{ old('bulk_rows') }}</textarea>
                    </div>
                    <x-secondary-button type="submit" class="w-full">Simpan &amp; Enroll Massal</x-secondary-button>
                </form>
            </x-ui.card>
        </div>

        {{-- Daftar Peserta Kelas --}}
        <div class="space-y-4 lg:col-span-2">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('practicum.classes.show', $practicumClass) }}" class="flex gap-2.5">
                    <x-text-input name="q" type="search" class="flex-1" :value="$search" placeholder="Cari NIM atau nama praktikan di kelas ini..." />
                    <x-primary-button>Cari</x-primary-button>
                </form>
            </x-ui.card>

            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Daftar Praktikan Terdaftar</h2>
                    <span class="text-xs tabular-nums text-secondary">{{ $enrollments->count() }} praktikan</span>
                </div>

                <div class="p-5">
                    @if ($enrollments->isEmpty())
                        <x-ui.empty-state
                            title="Belum ada praktikan terdaftar di kelas ini"
                            description="Daftarkan praktikan menggunakan form di samping."
                        />
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-sm">
                                <thead>
                                    <tr class="text-left text-xs font-medium text-secondary">
                                        <th class="pb-2.5 pr-3">NIM</th>
                                        <th class="px-3 pb-2.5">Nama Lengkap</th>
                                        <th class="px-3 pb-2.5">Status</th>
                                        <th class="pb-2.5 pl-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($enrollments as $enrollment)
                                        <tr class="hover:bg-subtle/40">
                                            <td class="py-2.5 pr-3 font-mono text-xs tabular-nums text-ink">{{ $enrollment->practicant->nim }}</td>
                                            <td class="px-3 py-2.5 font-medium text-ink">{{ $enrollment->practicant->full_name }}</td>
                                            <td class="px-3 py-2.5">
                                                <form method="POST" action="{{ route('practicum.enrollments.status', $enrollment) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="status" onchange="this.form.submit()" class="h-7 text-xs">
                                                        <option value="active" @selected($enrollment->status === 'active')>Aktif</option>
                                                        <option value="completed" @selected($enrollment->status === 'completed')>Selesai</option>
                                                        <option value="dropped" @selected($enrollment->status === 'dropped')>Keluar / Drop</option>
                                                    </select>
                                                </form>
                                            </td>
                                            <td class="py-2.5 pl-3 text-right">
                                                <form method="POST" action="{{ route('practicum.enrollments.destroy', $enrollment) }}" class="inline" onsubmit="return confirm('Keluarkan praktikan ini dari kelas? Nilai praktikan di kelas ini juga akan terhapus.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-danger hover:underline">Keluarkan</button>
                                                </form>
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
</x-app-layout>
