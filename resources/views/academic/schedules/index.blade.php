<x-app-layout title="Jadwal Kuliah">
    <x-slot name="header">
        <x-ui.page-header
            title="Jadwal Kuliah"
            subtitle="Kelola jadwal kuliah mingguan secara manual dengan deteksi otomatis jadwal yang bertabrakan."
        >
            <x-slot name="actions">
                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-800">
                    <a href="{{ route('academic.schedules', ['semester_id' => $selectedSemesterId, 'view' => 'weekly']) }}"
                       class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $viewMode === 'weekly' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                        Mingguan
                    </a>
                    <a href="{{ route('academic.schedules', ['semester_id' => $selectedSemesterId, 'view' => 'agenda']) }}"
                       class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $viewMode === 'agenda' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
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
            Terdeteksi <strong>{{ count($conflictIds) }}</strong> sesi jadwal yang saling bertabrakan pada semester ini (ditandai merah).
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Form Tambah Jadwal --}}
        <x-ui.card>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Tambah Jadwal Kuliah</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Input jadwal berulang mingguan (tidak ada import PDF).</p>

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
                        <select id="course_id" name="course_id" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected((int) old('course_id') === $course->id)>
                                    {{ $course->code ? $course->code . ' — ' : '' }}{{ $course->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="day_of_week" value="Hari" />
                        <select id="day_of_week" name="day_of_week" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                            @foreach ($dayOptions as $dayNum => $dayLabel)
                                <option value="{{ $dayNum }}" @selected((int) old('day_of_week', 1) === $dayNum)>{{ $dayLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="start_time" value="Waktu Mulai" />
                            <x-text-input id="start_time" name="start_time" type="time" class="mt-1 block w-full" :value="old('start_time', '08:00')" required />
                        </div>
                        <div>
                            <x-input-label for="end_time" value="Waktu Selesai" />
                            <x-text-input id="end_time" name="end_time" type="time" class="mt-1 block w-full" :value="old('end_time', '10:00')" required />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="room" value="Ruangan / Lokasi (Opsional)" />
                        <x-text-input id="room" name="room" type="text" class="mt-1 block w-full" :value="old('room')" placeholder="Gedung F - R.302" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="valid_from" value="Berlaku Dari (Opsional)" />
                            <x-text-input id="valid_from" name="valid_from" type="date" class="mt-1 block w-full" :value="old('valid_from')" />
                        </div>
                        <div>
                            <x-input-label for="valid_until" value="Sampai (Opsional)" />
                            <x-text-input id="valid_until" name="valid_until" type="date" class="mt-1 block w-full" :value="old('valid_until')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="notes" value="Catatan (Opsional)" />
                        <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full" :value="old('notes')" />
                    </div>

                    <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                        <input type="checkbox" name="allow_conflict" value="1" class="rounded border-slate-300 text-indigo-600" @checked(old('allow_conflict'))>
                        <span>Izinkan simpan meski terdeteksi bentrok</span>
                    </label>

                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                        Simpan Jadwal
                    </button>
                </form>
            @endif
        </x-ui.card>

        {{-- Daftar Jadwal --}}
        <div class="lg:col-span-2 space-y-4">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('academic.schedules') }}" class="flex flex-wrap items-center gap-3">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    <select name="semester_id" onchange="this.form.submit()" class="flex-1 rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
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
                        <x-ui.card padding="p-4">
                            <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $dayLabel }}</h3>
                                <x-ui.badge variant="neutral">{{ $daySchedules->count() }} sesi</x-ui.badge>
                            </div>

                            @if ($daySchedules->isEmpty())
                                <p class="py-3 text-xs text-slate-400 dark:text-slate-500">Tidak ada jadwal.</p>
                            @else
                                <div class="space-y-2.5">
                                    @foreach ($daySchedules as $sch)
                                        @php $isConflict = in_array($sch->id, $conflictIds, true); @endphp
                                        <div x-data="{ editing: false }" class="rounded-lg border p-3 {{ $isConflict ? 'border-rose-300 bg-rose-50/60 dark:border-rose-800 dark:bg-rose-950/30' : 'border-slate-200/80 bg-slate-50/60 dark:border-slate-800 dark:bg-slate-800/40' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs font-semibold tabular-nums text-indigo-600 dark:text-indigo-400">{{ $sch->formattedTimeRange() }}</span>
                                                        @if ($isConflict)
                                                            <x-ui.badge variant="danger">Bentrok</x-ui.badge>
                                                        @endif
                                                    </div>
                                                    <p class="mt-0.5 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $sch->course->name }}</p>
                                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                                        {{ $sch->room ? 'Ruang: ' . $sch->room : 'Ruang belum diisi' }}
                                                    </p>
                                                </div>
                                                <div class="flex items-center gap-1.5">
                                                    <button type="button" @click="editing = !editing" class="rounded px-2 py-1 text-xs text-slate-600 hover:bg-white dark:text-slate-300 dark:hover:bg-slate-700">Edit</button>
                                                    <form method="POST" action="{{ route('academic.schedules.destroy', $sch) }}" onsubmit="return confirm('Hapus jadwal ini?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="rounded px-2 py-1 text-xs text-rose-600 hover:bg-white dark:text-rose-400 dark:hover:bg-slate-700">Hapus</button>
                                                    </form>
                                                </div>
                                            </div>

                                            <div x-show="editing" x-cloak class="mt-3 border-t border-slate-200/70 pt-3 dark:border-slate-700">
                                                <form method="POST" action="{{ route('academic.schedules.update', $sch) }}" class="space-y-2 text-xs">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="course_id" value="{{ $sch->course_id }}">
                                                    <div class="grid grid-cols-3 gap-2">
                                                        <select name="day_of_week" class="rounded border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                                                            @foreach ($dayOptions as $d => $dl)
                                                                <option value="{{ $d }}" @selected($sch->day_of_week === $d)>{{ $dl }}</option>
                                                            @endforeach
                                                        </select>
                                                        <input type="time" name="start_time" value="{{ substr((string) $sch->start_time, 0, 5) }}" class="rounded border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950" required>
                                                        <input type="time" name="end_time" value="{{ substr((string) $sch->end_time, 0, 5) }}" class="rounded border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950" required>
                                                    </div>
                                                    <input type="text" name="room" value="{{ $sch->room }}" placeholder="Ruangan" class="w-full rounded border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                                                    <div class="flex items-center justify-between">
                                                        <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-500">
                                                            <input type="checkbox" name="allow_conflict" value="1" class="rounded border-slate-300 text-indigo-600">
                                                            <span>Izinkan bentrok</span>
                                                        </label>
                                                        <button type="submit" class="rounded bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white">Simpan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>
            @else
                <x-ui.card>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="py-2.5 pr-3">Hari</th>
                                    <th class="py-2.5 px-3">Jam</th>
                                    <th class="py-2.5 px-3">Mata Kuliah</th>
                                    <th class="py-2.5 px-3">Ruangan</th>
                                    <th class="py-2.5 px-3">Status</th>
                                    <th class="py-2.5 pl-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($schedules as $sch)
                                    @php $isConflict = in_array($sch->id, $conflictIds, true); @endphp
                                    <tr>
                                        <td class="py-3 pr-3 font-medium">{{ $sch->dayLabel() }}</td>
                                        <td class="py-3 px-3 tabular-nums">{{ $sch->formattedTimeRange() }}</td>
                                        <td class="py-3 px-3 font-semibold text-slate-900 dark:text-white">{{ $sch->course->name }}</td>
                                        <td class="py-3 px-3 text-slate-600 dark:text-slate-400">{{ $sch->room ?? '-' }}</td>
                                        <td class="py-3 px-3">
                                            <x-ui.badge :variant="$isConflict ? 'danger' : 'success'">
                                                {{ $isConflict ? 'Bentrok' : 'Aman' }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="py-3 pl-3 text-right">
                                            <form method="POST" action="{{ route('academic.schedules.destroy', $sch) }}" class="inline" onsubmit="return confirm('Hapus jadwal ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline dark:text-rose-400">Hapus</button>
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
