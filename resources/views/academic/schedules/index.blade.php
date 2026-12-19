<x-app-layout title="Jadwal Kuliah">
    <x-slot name="header">
        <x-ui.page-header
            title="Jadwal Kuliah"
            subtitle="Kelola jadwal kuliah mingguan secara manual dengan deteksi jadwal yang bertabrakan."
        >
            <x-slot name="actions">
                <div class="inline-flex rounded-md border border-line bg-surface p-0.5">
                    <a href="{{ route('academic.schedules', ['semester_id' => $selectedSemesterId, 'view' => 'weekly']) }}"
                       class="rounded px-2.5 py-1 text-xs font-medium transition-colors {{ $viewMode === 'weekly' ? 'bg-accent text-white dark:text-[#111315]' : 'text-secondary hover:text-ink' }}">
                        Mingguan
                    </a>
                    <a href="{{ route('academic.schedules', ['semester_id' => $selectedSemesterId, 'view' => 'agenda']) }}"
                       class="rounded px-2.5 py-1 text-xs font-medium transition-colors {{ $viewMode === 'agenda' ? 'bg-accent text-white dark:text-[#111315]' : 'text-secondary hover:text-ink' }}">
                        Agenda / List
                    </a>
                </div>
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

    @if (count($conflictIds) > 0)
        <x-ui.alert type="warning">
            Terdeteksi <strong class="font-semibold">{{ count($conflictIds) }}</strong> sesi jadwal yang saling bertabrakan pada semester ini.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Form Tambah Jadwal --}}
        <x-ui.card>
            <h2 class="text-sm font-semibold text-ink">Tambah Jadwal Kuliah</h2>
            <p class="mt-0.5 text-xs text-secondary">Input jadwal berulang mingguan (tanpa import PDF).</p>

            @if ($courses->isEmpty())
                <div class="mt-4">
                    <x-ui.empty-state
                        title="Belum ada mata kuliah"
                        description="Tambahkan mata kuliah pada semester terpilih sebelum membuat jadwal."
                        actionLabel="Tambah Mata Kuliah"
                        :actionHref="route('academic.courses', ['semester_id' => $selectedSemesterId])"
                    />
                </div>
            @else
                <form method="POST" action="{{ route('academic.schedules.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="course_id" value="Mata Kuliah" />
                        <select id="course_id" name="course_id" required class="mt-1 block h-9 w-full">
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected((int) old('course_id') === $course->id)>
                                    {{ $course->code ? $course->code . ' — ' : '' }}{{ $course->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="day_of_week" value="Hari" />
                        <select id="day_of_week" name="day_of_week" required class="mt-1 block h-9 w-full">
                            @foreach ($dayOptions as $dayNum => $dayLabel)
                                <option value="{{ $dayNum }}" @selected((int) old('day_of_week', 1) === $dayNum)>{{ $dayLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="start_time" value="Waktu Mulai" />
                            <x-text-input id="start_time" name="start_time" type="time" class="mt-1 block w-full tabular-nums" :value="old('start_time', '08:00')" required />
                        </div>
                        <div>
                            <x-input-label for="end_time" value="Waktu Selesai" />
                            <x-text-input id="end_time" name="end_time" type="time" class="mt-1 block w-full tabular-nums" :value="old('end_time', '10:00')" required />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="room" value="Ruangan / Lokasi" />
                        <x-text-input id="room" name="room" type="text" class="mt-1 block w-full" :value="old('room')" placeholder="Gedung F - R.302" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="valid_from" value="Berlaku Dari" />
                            <x-text-input id="valid_from" name="valid_from" type="date" class="mt-1 block w-full" :value="old('valid_from')" />
                        </div>
                        <div>
                            <x-input-label for="valid_until" value="Sampai" />
                            <x-text-input id="valid_until" name="valid_until" type="date" class="mt-1 block w-full" :value="old('valid_until')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="notes" value="Catatan (Opsional)" />
                        <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full" :value="old('notes')" />
                    </div>

                    <label class="flex items-center gap-2 text-xs text-secondary">
                        <input type="checkbox" name="allow_conflict" value="1" class="rounded border-line bg-surface text-accent focus:ring-accent" @checked(old('allow_conflict'))>
                        <span>Izinkan simpan meski terdeteksi bentrok</span>
                    </label>

                    <x-primary-button class="w-full">Simpan Jadwal</x-primary-button>
                </form>
            @endif
        </x-ui.card>

        {{-- Daftar Jadwal --}}
        <div class="space-y-4 lg:col-span-2">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('academic.schedules') }}" class="flex flex-wrap items-center gap-3">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    <select name="semester_id" onchange="this.form.submit()" class="h-9 flex-1">
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}" @selected($selectedSemesterId === $sem->id)>
                                {{ $sem->name }} ({{ $sem->academic_year }}) {{ $sem->is_active ? '— Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </x-ui.card>

            @if ($schedules->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="Belum ada jadwal kuliah pada semester ini"
                        description="Tambahkan jadwal kuliah mingguan melalui formulir di samping."
                    />
                </x-ui.card>
            @elseif ($viewMode === 'weekly')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($dayOptions as $dayNum => $dayLabel)
                        @php $daySchedules = $schedulesByDay->get($dayNum, collect()); @endphp
                        <x-ui.card padding="p-0">
                            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-ink">{{ $dayLabel }}</h3>
                                <span class="text-xs tabular-nums text-muted">{{ $daySchedules->count() }} sesi</span>
                            </div>

                            <div class="p-4">
                                @if ($daySchedules->isEmpty())
                                    <p class="py-2 text-xs text-muted">Tidak ada jadwal.</p>
                                @else
                                    <div class="divide-y divide-line">
                                        @foreach ($daySchedules as $sch)
                                            @php $isConflict = in_array($sch->id, $conflictIds, true); @endphp
                                            <div x-data="{ editing: false }" class="py-3 first:pt-0 last:pb-0 {{ $isConflict ? 'border-l-2 border-l-danger pl-3' : '' }}">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div>
                                                        <div class="flex items-center gap-2">
                                                            <span class="font-mono text-xs font-medium tabular-nums text-accent">{{ $sch->formattedTimeRange() }}</span>
                                                            @if ($isConflict)
                                                                <x-ui.badge variant="danger">Bentrok</x-ui.badge>
                                                            @endif
                                                        </div>
                                                        <p class="mt-0.5 text-sm font-medium text-ink">{{ $sch->course->name }}</p>
                                                        <p class="text-xs text-secondary">
                                                            {{ $sch->room ? 'Ruang ' . $sch->room : 'Ruang belum diisi' }}
                                                        </p>
                                                    </div>
                                                    <div class="flex items-center gap-1">
                                                        <button type="button" @click="editing = !editing" class="rounded px-2 py-1 text-xs text-secondary hover:bg-subtle hover:text-ink">Edit</button>
                                                        <form method="POST" action="{{ route('academic.schedules.destroy', $sch) }}" onsubmit="return confirm('Hapus jadwal ini?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="rounded px-2 py-1 text-xs text-danger hover:bg-danger-soft">Hapus</button>
                                                        </form>
                                                    </div>
                                                </div>

                                                <div x-show="editing" x-cloak class="mt-3 border-t border-line pt-3">
                                                    <form method="POST" action="{{ route('academic.schedules.update', $sch) }}" class="space-y-2 text-xs">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="course_id" value="{{ $sch->course_id }}">
                                                        <div class="grid grid-cols-3 gap-2">
                                                            <select name="day_of_week" class="h-8 text-xs">
                                                                @foreach ($dayOptions as $d => $dl)
                                                                    <option value="{{ $d }}" @selected($sch->day_of_week === $d)>{{ $dl }}</option>
                                                                @endforeach
                                                            </select>
                                                            <input type="time" name="start_time" value="{{ substr((string) $sch->start_time, 0, 5) }}" class="h-8 text-xs" required>
                                                            <input type="time" name="end_time" value="{{ substr((string) $sch->end_time, 0, 5) }}" class="h-8 text-xs" required>
                                                        </div>
                                                        <input type="text" name="room" value="{{ $sch->room }}" placeholder="Ruangan" class="h-8 w-full text-xs">
                                                        <div class="flex items-center justify-between">
                                                            <label class="inline-flex items-center gap-1.5 text-[11px] text-secondary">
                                                                <input type="checkbox" name="allow_conflict" value="1" class="rounded border-line bg-surface text-accent">
                                                                <span>Izinkan bentrok</span>
                                                            </label>
                                                            <x-primary-button class="h-7 px-2.5 text-xs">Simpan</x-primary-button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            @else
                <x-ui.card padding="p-5">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line text-sm">
                            <thead>
                                <tr class="text-left text-xs font-medium text-secondary">
                                    <th class="pb-2.5 pr-3">Hari</th>
                                    <th class="px-3 pb-2.5">Jam</th>
                                    <th class="px-3 pb-2.5">Mata Kuliah</th>
                                    <th class="px-3 pb-2.5">Ruangan</th>
                                    <th class="px-3 pb-2.5">Status</th>
                                    <th class="pb-2.5 pl-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($schedules as $sch)
                                    @php $isConflict = in_array($sch->id, $conflictIds, true); @endphp
                                    <tr class="hover:bg-subtle/40">
                                        <td class="py-2.5 pr-3 font-medium text-ink">{{ $sch->dayLabel() }}</td>
                                        <td class="px-3 py-2.5 font-mono text-xs tabular-nums text-secondary">{{ $sch->formattedTimeRange() }}</td>
                                        <td class="px-3 py-2.5 font-medium text-ink">{{ $sch->course->name }}</td>
                                        <td class="px-3 py-2.5 text-secondary">{{ $sch->room ?? '-' }}</td>
                                        <td class="px-3 py-2.5">
                                            <x-ui.badge :variant="$isConflict ? 'danger' : 'success'">
                                                {{ $isConflict ? 'Bentrok' : 'Aman' }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="py-2.5 pl-3 text-right">
                                            <form method="POST" action="{{ route('academic.schedules.destroy', $sch) }}" class="inline" onsubmit="return confirm('Hapus jadwal ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-danger hover:underline">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-app-layout>
