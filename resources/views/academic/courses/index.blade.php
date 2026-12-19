<x-app-layout title="Mata Kuliah">
    <x-slot name="header">
        <x-ui.page-header
            title="Mata Kuliah"
            subtitle="Kelola daftar mata kuliah, SKS, dosen pengampu, serta relasinya ke jadwal, nilai, dan task."
        >
            <x-slot name="actions">
                <x-ui.badge variant="primary">Total SKS terfilter: {{ $totalCredits }} SKS</x-ui.badge>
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
        {{-- Tambah Mata Kuliah --}}
        <x-ui.card>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Tambah Mata Kuliah</h2>

            @if ($semesters->isEmpty())
                <div class="mt-4">
                    <x-ui.empty-state
                        title="Belum ada semester"
                        description="Buat semester terlebih dahulu sebelum menambahkan mata kuliah."
                        actionLabel="Buat Semester"
                        :actionHref="route('academic.semesters')"
                    />
                </div>
            @else
                <form method="POST" action="{{ route('academic.courses.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="semester_id" value="Semester" />
                        <select id="semester_id" name="semester_id" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                            @foreach ($semesters as $sem)
                                <option value="{{ $sem->id }}" @selected((int) old('semester_id', $selectedSemesterId) === $sem->id)>
                                    {{ $sem->name }} ({{ $sem->academic_year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <x-input-label for="code" value="Kode MK (Opsional)" />
                            <x-text-input id="code" name="code" type="text" class="mt-1 block w-full" :value="old('code')" placeholder="SIF2101" />
                        </div>
                        <div>
                            <x-input-label for="credits" value="SKS" />
                            <x-text-input id="credits" name="credits" type="number" min="1" max="12" class="mt-1 block w-full" :value="old('credits', 3)" required />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="name" value="Nama Mata Kuliah" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required placeholder="Basis Data" />
                    </div>

                    <div>
                        <x-input-label for="lecturer" value="Dosen Pengampu (Opsional)" />
                        <x-text-input id="lecturer" name="lecturer" type="text" class="mt-1 block w-full" :value="old('lecturer')" />
                    </div>

                    <div>
                        <x-input-label for="notes" value="Catatan (Opsional)" />
                        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-xs focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                        Simpan Mata Kuliah
                    </button>
                </form>
            @endif
        </x-ui.card>

        {{-- Filter & Daftar MK --}}
        <div class="lg:col-span-2 space-y-4">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('academic.courses') }}" class="flex flex-col gap-3 sm:flex-row">
                    <select name="semester_id" class="rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                        <option value="">Semua Semester</option>
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}" @selected((int) $selectedSemesterId === $sem->id)>
                                {{ $sem->name }} ({{ $sem->academic_year }})
                            </option>
                        @endforeach
                    </select>
                    <x-text-input name="q" type="search" class="flex-1" :value="$search" placeholder="Cari kode, nama mata kuliah, atau dosen..." />
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-indigo-600 dark:hover:bg-indigo-500">
                        Filter
                    </button>
                </form>
            </x-ui.card>

            @if ($courses->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="Belum ada mata kuliah yang cocok"
                        description="Tambahkan mata kuliah baru atau ubah filter pencarian."
                    />
                </x-ui.card>
            @else
                <div class="space-y-3">
                    @foreach ($courses as $course)
                        <x-ui.card x-data="{ editing: false }">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($course->code)
                                            <x-ui.badge variant="neutral">{{ $course->code }}</x-ui.badge>
                                        @endif
                                        <a href="{{ route('academic.courses.show', $course) }}" class="text-base font-semibold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-400">
                                            {{ $course->name }}
                                        </a>
                                        <x-ui.badge variant="primary">{{ $course->credits }} SKS</x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                        {{ $course->semester->name }}
                                        @if ($course->lecturer)
                                            &bull; Dosen: {{ $course->lecturer }}
                                        @endif
                                        &bull; {{ $course->schedules->count() }} jadwal
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('academic.courses.show', $course) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                        Detail
                                    </a>
                                    <button type="button" @click="editing = !editing" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('academic.courses.destroy', $course) }}" onsubmit="return confirm('Hapus mata kuliah ini beserta jadwal dan nilainya?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="editing" x-cloak class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800">
                                <form method="POST" action="{{ route('academic.courses.update', $course) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <x-input-label value="Semester" />
                                        <select name="semester_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                                            @foreach ($semesters as $sem)
                                                <option value="{{ $sem->id }}" @selected($course->semester_id === $sem->id)>{{ $sem->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2">
                                        <div class="col-span-2">
                                            <x-input-label value="Kode" />
                                            <x-text-input name="code" type="text" class="mt-1 block w-full" :value="$course->code" />
                                        </div>
                                        <div>
                                            <x-input-label value="SKS" />
                                            <x-text-input name="credits" type="number" min="1" max="12" class="mt-1 block w-full" :value="$course->credits" required />
                                        </div>
                                    </div>
                                    <div>
                                        <x-input-label value="Nama Mata Kuliah" />
                                        <x-text-input name="name" type="text" class="mt-1 block w-full" :value="$course->name" required />
                                    </div>
                                    <div>
                                        <x-input-label value="Dosen" />
                                        <x-text-input name="lecturer" type="text" class="mt-1 block w-full" :value="$course->lecturer" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <x-input-label value="Catatan" />
                                        <textarea name="notes" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">{{ $course->notes }}</textarea>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end gap-2">
                                        <button type="button" @click="editing = false" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 dark:border-slate-700 dark:text-slate-300">Batal</button>
                                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>

                <div>
                    {{ $courses->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
