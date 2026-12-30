<x-app-layout title="Daftar Tugas">
    <x-slot name="header">
        <x-ui.page-header
            title="Daftar Tugas"
            subtitle="Kelola tugas kuliah, praktikum, dan pribadi lengkap dengan prioritas, batas waktu, dan rincian tugas."
        >
            <x-slot name="actions">
                @if ($overdueCount > 0)
                    <x-ui.badge variant="danger">{{ $overdueCount }} Overdue</x-ui.badge>
                @endif
                <div class="inline-flex rounded-md border border-line bg-surface p-0.5">
                    <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => 'list'])) }}"
                       class="rounded px-2.5 py-1 text-xs font-medium transition-colors {{ $viewMode === 'list' ? 'bg-accent text-white dark:text-[#111315]' : 'text-secondary hover:text-ink' }}">
                        List
                    </a>
                    <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => 'kanban'])) }}"
                       class="rounded px-2.5 py-1 text-xs font-medium transition-colors {{ $viewMode === 'kanban' ? 'bg-accent text-white dark:text-[#111315]' : 'text-secondary hover:text-ink' }}">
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
            <h2 class="text-sm font-semibold text-ink">Tambah Task Baru</h2>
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
                        <select id="category" name="category" class="mt-1 block h-9 w-full">
                            <option value="">Umum</option>
                            @foreach ($categoryOptions as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="priority" value="Prioritas" />
                        <select id="priority" name="priority" class="mt-1 block h-9 w-full">
                            @foreach ($priorityOptions as $pKey => $pLabel)
                                <option value="{{ $pKey }}" @selected(old('priority', 'medium') === $pKey)>{{ $pLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <x-input-label for="course_id" value="Mata Kuliah Terkait (Opsional)" />
                    <select id="course_id" name="course_id" class="mt-1 block h-9 w-full">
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
                        <x-input-label for="due_at" value="Deadline" />
                        <x-text-input id="due_at" name="due_at" type="datetime-local" class="mt-1 block w-full" :value="old('due_at')" />
                    </div>
                    <div>
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status" class="mt-1 block h-9 w-full">
                            @foreach ($statusOptions as $sKey => $sLabel)
                                <option value="{{ $sKey }}" @selected(old('status', 'todo') === $sKey)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <x-input-label for="description" value="Deskripsi / Catatan" />
                    <textarea id="description" name="description" rows="2" class="mt-1 block w-full">{{ old('description') }}</textarea>
                </div>

                <div>
                    <x-input-label for="subtasks_text" value="Subtasks (1 baris = 1 item)" />
                    <textarea id="subtasks_text" name="subtasks_text" rows="3" placeholder="Baca modul 3&#10;Buat ERD&#10;Export PDF" class="mt-1 block w-full">{{ old('subtasks_text') }}</textarea>
                </div>

                <x-primary-button class="w-full">Simpan Task</x-primary-button>
            </form>
        </x-ui.card>

        {{-- Filter & Daftar Tasks --}}
        <div class="space-y-4 lg:col-span-2">
            <x-ui.card padding="p-4">
                <form method="GET" action="{{ route('tasks.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    <x-text-input name="q" type="search" :value="$filters['q']" placeholder="Cari task..." class="sm:col-span-2" />
                    <select name="status" class="h-9 text-xs">
                        <option value="">Semua Status</option>
                        @foreach ($statusOptions as $sKey => $sLabel)
                            <option value="{{ $sKey }}" @selected($filters['status'] === $sKey)>{{ $sLabel }}</option>
                        @endforeach
                    </select>
                    <select name="priority" class="h-9 text-xs">
                        <option value="">Semua Prioritas</option>
                        @foreach ($priorityOptions as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected($filters['priority'] === $pKey)>{{ $pLabel }}</option>
                        @endforeach
                    </select>
                    <select name="deadline" class="h-9 text-xs">
                        <option value="">Semua Deadline</option>
                        <option value="overdue" @selected($filters['deadline'] === 'overdue')>Terlambat (Overdue)</option>
                        <option value="today" @selected($filters['deadline'] === 'today')>Hari Ini</option>
                        <option value="upcoming" @selected($filters['deadline'] === 'upcoming')>7 Hari Ke Depan</option>
                    </select>
                    <div class="flex gap-1.5">
                        <x-primary-button class="flex-1 text-xs">Filter</x-primary-button>
                        <a href="{{ route('tasks.index', ['view' => $viewMode]) }}" class="inline-flex h-9 items-center rounded-md border border-line bg-surface px-2.5 text-xs text-secondary hover:bg-subtle hover:text-ink">Reset</a>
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
                        <x-ui.card padding="p-0">
                            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-ink">{{ $sLabel }}</h3>
                                <span class="text-xs tabular-nums text-muted">{{ $colTasks->count() }}</span>
                            </div>
                            <div class="p-4">
                                @if ($colTasks->isEmpty())
                                    <p class="py-3 text-center text-xs text-muted">Kosong</p>
                                @else
                                    <div class="divide-y divide-line">
                                        @foreach ($colTasks as $task)
                                            <div class="py-3 first:pt-0 last:pb-0 {{ $task->isOverdue() ? 'border-l-2 border-l-danger pl-3' : '' }}">
                                                <div class="flex items-start justify-between gap-2">
                                                    <p class="text-sm font-medium text-ink">{{ $task->title }}</p>
                                                    <x-ui.badge :variant="match($task->priority) { 'urgent' => 'danger', 'high' => 'warning', 'medium' => 'primary', default => 'neutral' }">
                                                        {{ $task->priorityLabel() }}
                                                    </x-ui.badge>
                                                </div>
                                                @if ($task->due_at)
                                                    <p class="mt-1 text-xs tabular-nums {{ $task->isOverdue() ? 'font-medium text-danger' : 'text-secondary' }}">
                                                        Deadline: {{ \App\Support\Formatters::dateTime($task->due_at) }}
                                                        @if ($task->isOverdue()) (Overdue) @endif
                                                    </p>
                                                @endif
                                                <form method="POST" action="{{ route('tasks.status', $task) }}" class="mt-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="status" onchange="this.form.submit()" class="h-8 w-full text-xs">
                                                        @foreach ($statusOptions as $optKey => $optLabel)
                                                            <option value="{{ $optKey }}" @selected($task->status === $optKey)>{{ $optLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            @else
                <div class="divide-y divide-line rounded-lg border border-line bg-surface">
                    @foreach ($tasks as $task)
                        @php
                            $completedSubtasks = $task->subtasks->where('is_completed', true)->count();
                            $totalSubtasks = $task->subtasks->count();
                        @endphp
                        <div x-data="{ openSubtasks: false }" class="p-4 sm:p-5 {{ $task->isOverdue() ? 'border-l-2 border-l-danger' : '' }}">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-semibold {{ $task->status === 'done' ? 'line-through text-muted' : 'text-ink' }}">
                                            {{ $task->title }}
                                        </h3>
                                        @if ($task->isOverdue())
                                            <x-ui.badge variant="danger">Overdue</x-ui.badge>
                                        @endif
                                        @if (in_array($task->priority, ['urgent', 'high'], true))
                                            <x-ui.badge :variant="$task->priority === 'urgent' ? 'danger' : 'warning'">
                                                {{ $task->priorityLabel() }}
                                            </x-ui.badge>
                                        @endif
                                    </div>

                                    @if ($task->description)
                                        <p class="text-xs text-secondary">{{ $task->description }}</p>
                                    @endif

                                    <div class="flex flex-wrap items-center gap-3 text-xs text-secondary">
                                        <span>{{ $task->statusLabel() }}</span>
                                        @if ($task->category)
                                            <span>&bull; {{ $task->category }}</span>
                                        @endif
                                        @if ($task->course)
                                            <span>&bull; {{ $task->course->name }}</span>
                                        @endif
                                        @if ($task->due_at)
                                            <span class="tabular-nums {{ $task->isOverdue() ? 'font-medium text-danger' : '' }}">
                                                &bull; Deadline: {{ \App\Support\Formatters::dateTime($task->due_at) }}
                                            </span>
                                        @endif
                                        @if ($totalSubtasks > 0)
                                            <span class="tabular-nums">&bull; Checklist: {{ $completedSubtasks }}/{{ $totalSubtasks }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('tasks.status', $task) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" class="h-7 text-xs">
                                            @foreach ($statusOptions as $optKey => $optLabel)
                                                <option value="{{ $optKey }}" @selected($task->status === $optKey)>{{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <button type="button" @click="openSubtasks = !openSubtasks" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink hover:bg-subtle">
                                        Subtasks ({{ $totalSubtasks }})
                                    </button>
                                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Hapus task ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-7 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-danger hover:bg-danger-soft">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div x-show="openSubtasks" x-cloak class="mt-3.5 border-t border-line pt-3">
                                <ul class="space-y-2">
                                    @foreach ($task->subtasks as $subtask)
                                        <li class="flex items-center justify-between gap-2 text-xs">
                                            <form method="POST" action="{{ route('subtasks.toggle', $subtask) }}" class="flex items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="checkbox" onchange="this.form.submit()" class="rounded border-line bg-surface text-accent focus:ring-accent" @checked($subtask->is_completed)>
                                                <span class="{{ $subtask->is_completed ? 'line-through text-muted' : 'text-ink' }}">{{ $subtask->title }}</span>
                                            </form>
                                            <form method="POST" action="{{ route('subtasks.destroy', $subtask) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-danger hover:underline">Hapus</button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>

                                <form method="POST" action="{{ route('tasks.subtasks.store', $task) }}" class="mt-3 flex gap-2">
                                    @csrf
                                    <x-text-input name="title" type="text" class="h-8 flex-1 text-xs" placeholder="Tambah subtask baru..." required />
                                    <x-primary-button class="h-8 px-3 text-xs">Tambah</x-primary-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
