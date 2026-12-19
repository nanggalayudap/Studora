<x-app-layout title="Tasks & To-Do">
    <x-slot name="header">
        <x-ui.page-header
            title="Tasks &amp; To-Do"
            subtitle="Kelola tugas kuliah, praktikum, dan pribadi lengkap dengan prioritas, deadline, dan subtasks."
        >
            <x-slot name="actions">
                @if ($overdueCount > 0)
                    <x-ui.badge variant="danger">{{ $overdueCount }} Overdue</x-ui.badge>
                @endif
                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-800">
                    <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => 'list'])) }}"
                       class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $viewMode === 'list' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                        List
                    </a>
                    <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => 'kanban'])) }}"
                       class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $viewMode === 'kanban' ? 'bg-indigo-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                        Kanban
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Form Tambah Task --}}
        <x-ui.card>
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Tambah Task Baru</h2>
            <form method="POST" action="{{ route('tasks.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <input type="hidden" name="view" value="{{ $viewMode }}">

                <div>
                    <x-input-label for="title" value="Judul Task" />
                    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" required placeholder="Selesaikan laporan Basis Data" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="category" value="Kategori" />
                        <select id="category" name="category" class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                            <option value="">Umum</option>
                            @foreach ($categoryOptions as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="priority" value="Prioritas" />
                        <select id="priority" name="priority" class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                            @foreach ($priorityOptions as $pKey => $pLabel)
                                <option value="{{ $pKey }}" @selected(old('priority', 'medium') === $pKey)>{{ $pLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <x-input-label for="course_id" value="Mata Kuliah Terkait (Opsional)" />
                    <select id="course_id" name="course_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                        <option value="">Tidak terkait mata kuliah</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((int) old('course_id') === $course->id)>
                                {{ $course->name }} ({{ $course->semester->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="due_at" value="Deadline (Opsional)" />
                        <x-text-input id="due_at" name="due_at" type="datetime-local" class="mt-1 block w-full" :value="old('due_at')" />
                    </div>
                    <div>
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status" class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                            @foreach ($statusOptions as $sKey => $sLabel)
                                <option value="{{ $sKey }}" @selected(old('status', 'todo') === $sKey)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <x-input-label for="description" value="Deskripsi / Catatan (Opsional)" />
                    <textarea id="description" name="description" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">{{ old('description') }}</textarea>
                </div>

                <div>
                    <x-input-label for="subtasks_text" value="Subtasks / Checklist (Opsional, 1 baris = 1 item)" />
                    <textarea id="subtasks_text" name="subtasks_text" rows="3" placeholder="Baca modul 3&#10;Buat ERD&#10;Export PDF" class="mt-1 block w-full rounded-lg border-slate-300 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">{{ old('subtasks_text') }}</textarea>
                </div>

                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                    Simpan Task
                </button>
            </form>
        </x-ui.card>

        {{-- Filter & Daftar Tasks --}}
        <div class="lg:col-span-2 space-y-4">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('tasks.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    <x-text-input name="q" type="search" :value="$filters['q']" placeholder="Cari task..." class="sm:col-span-2" />
                    <select name="status" class="rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                        <option value="">Semua Status</option>
                        @foreach ($statusOptions as $sKey => $sLabel)
                            <option value="{{ $sKey }}" @selected($filters['status'] === $sKey)>{{ $sLabel }}</option>
                        @endforeach
                    </select>
                    <select name="priority" class="rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                        <option value="">Semua Prioritas</option>
                        @foreach ($priorityOptions as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected($filters['priority'] === $pKey)>{{ $pLabel }}</option>
                        @endforeach
                    </select>
                    <select name="deadline" class="rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                        <option value="">Semua Deadline</option>
                        <option value="overdue" @selected($filters['deadline'] === 'overdue')>Terlambat (Overdue)</option>
                        <option value="today" @selected($filters['deadline'] === 'today')>Hari Ini</option>
                        <option value="upcoming" @selected($filters['deadline'] === 'upcoming')>7 Hari Ke Depan</option>
                    </select>
                    <div class="flex gap-1.5">
                        <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-indigo-600">Filter</button>
                        <a href="{{ route('tasks.index', ['view' => $viewMode]) }}" class="rounded-lg border border-slate-200 px-2.5 py-2 text-xs text-slate-600 dark:border-slate-700 dark:text-slate-300">Reset</a>
                    </div>
                </form>
            </x-ui.card>

            @if ($tasks->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="Tidak ada task ditemukan"
                        description="Tambahkan task baru atau sesuaikan filter pencarian di atas."
                    />
                </x-ui.card>
            @elseif ($viewMode === 'kanban')
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($statusOptions as $sKey => $sLabel)
                        @php $colTasks = $tasksByStatus->get($sKey, collect()); @endphp
                        <x-ui.card padding="p-4">
                            <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $sLabel }}</h3>
                                <x-ui.badge variant="neutral">{{ $colTasks->count() }}</x-ui.badge>
                            </div>
                            @if ($colTasks->isEmpty())
                                <p class="py-4 text-center text-xs text-slate-400">Kosong</p>
                            @else
                                <div class="space-y-3">
                                    @foreach ($colTasks as $task)
                                        <div class="rounded-lg border p-3 {{ $task->isOverdue() ? 'border-rose-300 bg-rose-50/50 dark:border-rose-900 dark:bg-rose-950/20' : 'border-slate-200/80 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/40' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $task->title }}</p>
                                                <x-ui.badge :variant="match($task->priority) { 'urgent' => 'danger', 'high' => 'warning', 'medium' => 'primary', default => 'neutral' }">
                                                    {{ $task->priorityLabel() }}
                                                </x-ui.badge>
                                            </div>
                                            @if ($task->due_at)
                                                <p class="mt-1 text-xs {{ $task->isOverdue() ? 'font-semibold text-rose-600 dark:text-rose-400' : 'text-slate-500' }}">
                                                    Deadline: {{ \App\Support\Formatters::dateTime($task->due_at) }}
                                                    @if ($task->isOverdue()) (Overdue) @endif
                                                </p>
                                            @endif
                                            <form method="POST" action="{{ route('tasks.status', $task) }}" class="mt-2.5 flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status" onchange="this.form.submit()" class="w-full rounded border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                                                    @foreach ($statusOptions as $optKey => $optLabel)
                                                        <option value="{{ $optKey }}" @selected($task->status === $optKey)>{{ $optLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($tasks as $task)
                        @php
                            $completedSubtasks = $task->subtasks->where('is_completed', true)->count();
                            $totalSubtasks = $task->subtasks->count();
                        @endphp
                        <x-ui.card x-data="{ openSubtasks: false }">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-semibold {{ $task->status === 'done' ? 'line-through text-slate-400' : 'text-slate-900 dark:text-white' }}">
                                            {{ $task->title }}
                                        </h3>
                                        <x-ui.badge :variant="match($task->priority) { 'urgent' => 'danger', 'high' => 'warning', 'medium' => 'primary', default => 'neutral' }">
                                            {{ $task->priorityLabel() }}
                                        </x-ui.badge>
                                        <x-ui.badge :variant="$task->status === 'done' ? 'success' : ($task->status === 'in_progress' ? 'primary' : 'neutral')">
                                            {{ $task->statusLabel() }}
                                        </x-ui.badge>
                                        @if ($task->isOverdue())
                                            <x-ui.badge variant="danger">Overdue</x-ui.badge>
                                        @endif
                                    </div>

                                    @if ($task->description)
                                        <p class="text-xs text-slate-600 dark:text-slate-400">{{ $task->description }}</p>
                                    @endif

                                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                                        @if ($task->category)
                                            <span>Kategori: <strong>{{ $task->category }}</strong></span>
                                        @endif
                                        @if ($task->course)
                                            <span>MK: <strong>{{ $task->course->name }}</strong></span>
                                        @endif
                                        @if ($task->due_at)
                                            <span class="{{ $task->isOverdue() ? 'font-semibold text-rose-600 dark:text-rose-400' : '' }}">
                                                Deadline: {{ \App\Support\Formatters::dateTime($task->due_at) }}
                                            </span>
                                        @endif
                                        @if ($totalSubtasks > 0)
                                            <span>Checklist: <strong>{{ $completedSubtasks }}/{{ $totalSubtasks }}</strong></span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('tasks.status', $task) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" class="rounded-lg border-slate-300 text-xs dark:border-slate-700 dark:bg-slate-950">
                                            @foreach ($statusOptions as $optKey => $optLabel)
                                                <option value="{{ $optKey }}" @selected($task->status === $optKey)>{{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <button type="button" @click="openSubtasks = !openSubtasks" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                                        Subtasks ({{ $totalSubtasks }})
                                    </button>
                                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Hapus task ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="openSubtasks" x-cloak class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-800">
                                <ul class="space-y-2">
                                    @foreach ($task->subtasks as $subtask)
                                        <li class="flex items-center justify-between gap-2 text-xs">
                                            <form method="POST" action="{{ route('subtasks.toggle', $subtask) }}" class="flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="checkbox" onchange="this.form.submit()" class="rounded border-slate-300 text-indigo-600" @checked($subtask->is_completed)>
                                                <span class="{{ $subtask->is_completed ? 'line-through text-slate-400' : 'text-slate-700 dark:text-slate-200' }}">{{ $subtask->title }}</span>
                                            </form>
                                            <form method="POST" action="{{ route('subtasks.destroy', $subtask) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-500 hover:underline">Hapus</button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>

                                <form method="POST" action="{{ route('tasks.subtasks.store', $task) }}" class="mt-3 flex gap-2">
                                    @csrf
                                    <x-text-input name="title" type="text" class="flex-1 text-xs" placeholder="Tambah subtask baru..." required />
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white dark:bg-indigo-600">Tambah</button>
                                </form>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
