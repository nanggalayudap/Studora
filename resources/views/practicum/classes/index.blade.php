<x-app-layout title="Kelas Praktikum">
    <x-slot name="header">
        <x-ui.page-header
            title="Kelas Praktikum"
            subtitle="Kelola kelas (misalnya ALPRO A, ALPRO B), jadwal, ruangan, dan akses ke daftar praktikan serta input nilai."
        />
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
        <x-ui.card>
            <h2 class="text-sm font-semibold text-ink">Tambah Kelas Praktikum</h2>

            @if ($subjects->isEmpty())
                <div class="mt-4">
                    <x-ui.empty-state
                        title="Belum ada mata praktikum"
                        description="Tambahkan mata praktikum pada periode terpilih sebelum membuat kelas."
                        actionLabel="Kelola Mata Praktikum"
                        :actionHref="route('practicum.subjects')"
                    />
                </div>
            @else
                <form method="POST" action="{{ route('practicum.classes.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="practicum_subject_id" value="Mata Praktikum" />
                        <select id="practicum_subject_id" name="practicum_subject_id" required class="mt-1 block h-9 w-full">
                            @foreach ($subjects as $subj)
                                <option value="{{ $subj->id }}" @selected((int) old('practicum_subject_id', $selectedSubjectId) === $subj->id)>
                                    {{ $subj->name }} ({{ $subj->period->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="name" value="Nama Kelas" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="ALPRO A" />
                    </div>

                    <div>
                        <x-input-label for="schedule_text" value="Jadwal Praktikum (Opsional)" />
                        <x-text-input id="schedule_text" name="schedule_text" type="text" class="mt-1 block w-full" :value="old('schedule_text')" placeholder="Selasa, 13:00 – 15:00" />
                    </div>

                    <div>
                        <x-input-label for="room" value="Ruangan (Opsional)" />
                        <x-text-input id="room" name="room" type="text" class="mt-1 block w-full" :value="old('room')" placeholder="Lab Pemrograman 1" />
                    </div>

                    <div>
                        <x-input-label for="notes" value="Catatan (Opsional)" />
                        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full">{{ old('notes') }}</textarea>
                    </div>

                    <x-primary-button class="w-full">Simpan Kelas</x-primary-button>
                </form>
            @endif
        </x-ui.card>

        <div class="space-y-4 lg:col-span-2">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('practicum.classes') }}" class="flex flex-col gap-2.5 sm:flex-row">
                    <select name="period_id" onchange="this.form.submit()" class="h-9 flex-1">
                        <option value="">Semua Periode</option>
                        @foreach ($periods as $p)
                            <option value="{{ $p->id }}" @selected((int) $selectedPeriodId === $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <select name="subject_id" onchange="this.form.submit()" class="h-9 flex-1">
                        <option value="">Semua Mata Praktikum</option>
                        @foreach ($subjects as $subj)
                            <option value="{{ $subj->id }}" @selected((int) $selectedSubjectId === $subj->id)>{{ $subj->name }}</option>
                        @endforeach
                    </select>
                </form>
            </x-ui.card>

            @if ($classes->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="Belum ada kelas praktikum"
                        description="Tambahkan kelas praktikum melalui form di samping."
                    />
                </x-ui.card>
            @else
                <div class="divide-y divide-line rounded-lg border border-line bg-surface">
                    @foreach ($classes as $cls)
                        <div x-data="{ editing: false }" class="p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('practicum.classes.show', $cls) }}" class="text-sm font-semibold text-ink hover:text-accent hover:underline">
                                            {{ $cls->name }}
                                        </a>
                                        <x-ui.badge variant="neutral">{{ $cls->subject->name }}</x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-secondary">
                                        {{ $cls->subject->period->name }}
                                        @if ($cls->schedule_text) &bull; {{ $cls->schedule_text }} @endif
                                        @if ($cls->room) &bull; Ruang {{ $cls->room }} @endif
                                    </p>
                                    <div class="mt-2 flex flex-wrap gap-4 text-xs text-secondary">
                                        <span><strong class="font-medium tabular-nums text-ink">{{ $cls->enrollments_count }}</strong> Praktikan</span>
                                        <span><strong class="font-medium tabular-nums text-ink">{{ $cls->modules_count }}</strong> Modul</span>
                                        <span><strong class="font-medium tabular-nums text-ink">{{ $cls->assessments_count }}</strong> Assessment</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('practicum.classes.show', $cls) }}" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                        Praktikan
                                    </a>
                                    <a href="{{ route('practicum.modules', ['class_id' => $cls->id]) }}" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                        Modul &amp; Nilai
                                    </a>
                                    <a href="{{ route('practicum.scores', ['class_id' => $cls->id]) }}" class="inline-flex h-7 items-center rounded-md bg-accent px-2.5 text-xs font-medium text-white dark:text-[#111315] hover:bg-accent-hover">
                                        Input Nilai
                                    </a>
                                    <button type="button" @click="editing = !editing" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('practicum.classes.destroy', $cls) }}" onsubmit="return confirm('Hapus kelas ini beserta enrollment, modul, dan nilainya?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-danger hover:bg-danger-soft">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="editing" x-cloak class="mt-4 border-t border-line pt-4">
                                <form method="POST" action="{{ route('practicum.classes.update', $cls) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="practicum_subject_id" value="{{ $cls->practicum_subject_id }}">
                                    <div>
                                        <x-input-label value="Nama Kelas" />
                                        <x-text-input name="name" type="text" class="mt-1 block w-full" :value="$cls->name" required />
                                    </div>
                                    <div>
                                        <x-input-label value="Ruangan" />
                                        <x-text-input name="room" type="text" class="mt-1 block w-full" :value="$cls->room" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <x-input-label value="Jadwal Praktikum" />
                                        <x-text-input name="schedule_text" type="text" class="mt-1 block w-full" :value="$cls->schedule_text" />
                                    </div>
                                    <div class="flex justify-end gap-2 sm:col-span-2">
                                        <x-secondary-button type="button" @click="editing = false" class="h-8 text-xs">Batal</x-secondary-button>
                                        <x-primary-button class="h-8 text-xs">Simpan</x-primary-button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
