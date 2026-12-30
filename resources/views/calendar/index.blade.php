<x-app-layout title="Kalender Terpadu">
    <x-slot name="header">
        <x-ui.page-header
            title="Kalender Terpadu"
            subtitle="Menggabungkan jadwal kuliah, deadline tugas, jadwal praktikum, sesi belajar, dan agenda pribadi tanpa duplikasi."
        >
            <x-slot name="actions">
                <div class="inline-flex rounded-md border border-line bg-surface p-0.5 text-xs">
                    @foreach (['month' => 'Bulanan', 'week' => 'Mingguan', 'agenda' => 'Agenda'] as $mode => $label)
                        <a href="{{ route('calendar.index', ['view' => $mode, 'date' => $anchorDate->toDateString(), 'category' => $category]) }}"
                           class="rounded px-2.5 py-1 font-medium transition-colors {{ $viewMode === $mode ? 'bg-accent text-white dark:text-[#111315]' : 'text-secondary hover:text-ink' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    @if (session('status'))
        <x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert type="danger" class="mb-4">
            <ul class="list-inside list-disc space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    {{-- Toolbar: Navigation & Category Filter --}}
    <x-ui.card class="mb-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('calendar.index', ['view' => $viewMode, 'date' => $prevDate, 'category' => $category]) }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    &larr; Sebelumnya
                </a>
                <a href="{{ route('calendar.index', ['view' => $viewMode, 'date' => now()->toDateString(), 'category' => $category]) }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    Hari Ini
                </a>
                <a href="{{ route('calendar.index', ['view' => $viewMode, 'date' => $nextDate, 'category' => $category]) }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    Berikutnya &rarr;
                </a>
                <span class="ml-2 text-sm font-semibold text-ink">{{ $periodTitle }}</span>
            </div>

            <form method="GET" action="{{ route('calendar.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                <input type="hidden" name="date" value="{{ $anchorDate->toDateString() }}">
                <select name="category" onchange="this.form.submit()" class="h-8 rounded-md border border-line bg-surface px-2.5 text-xs text-ink">
                    @foreach ($categoryOptions as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- Subtle Legend --}}
        <div class="mt-3 flex flex-wrap items-center gap-3 border-t border-line pt-3 text-[11px] text-secondary">
            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-accent"></span> Jadwal Kuliah / Akademik</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-warning"></span> Deadline Tugas</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-success"></span> Praktikum</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-muted"></span> Sesi Belajar / Pribadi</span>
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-4">
        {{-- Calendar Grid / Timeline --}}
        <div class="xl:col-span-3">
            @if ($viewMode === 'month')
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="grid grid-cols-7 border-b border-line bg-subtle text-center text-[11px] font-semibold uppercase tracking-wider text-secondary">
                        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                            <div class="py-2">{{ $dayName }}</div>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-7 divide-x divide-y divide-line">
                        @foreach ($monthCells as $cell)
                            @php
                                $cellBg = ! $cell['in_month'] ? 'bg-subtle/40 text-muted' : 'bg-surface';
                            @endphp
                            <div class="min-h-[112px] p-1.5 {{ $cellBg }}">
                                <div class="mb-1 flex items-center justify-between">
                                    <a href="{{ route('calendar.index', ['view' => 'agenda', 'date' => $cell['date']->toDateString(), 'category' => $category]) }}"
                                       class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs tabular-nums {{ $cell['is_today'] ? 'bg-accent font-semibold text-white dark:text-[#111315]' : ($cell['in_month'] ? 'font-medium text-ink hover:bg-subtle' : 'text-muted') }}">
                                        {{ $cell['date']->day }}
                                    </a>
                                    @if ($cell['items']->isNotEmpty())
                                        <span class="text-[10px] text-muted tabular-nums">{{ $cell['items']->count() }}</span>
                                    @endif
                                </div>
                                <div class="space-y-1">
                                    @foreach ($cell['items']->take(3) as $item)
                                        @php
                                            $borderTone = match ($item['category']) {
                                                'task_deadline' => 'border-l-warning',
                                                'practicum_schedule' => 'border-l-success',
                                                'class_schedule', 'academic_event' => 'border-l-accent',
                                                default => 'border-l-line-strong',
                                            };
                                        @endphp
                                        <div class="rounded border border-line border-l-2 {{ $borderTone }} bg-subtle/60 px-1.5 py-0.5 text-[11px] leading-tight {{ $item['is_completed'] ? 'line-through opacity-60' : '' }}"
                                             title="{{ $item['category_label'] }} • {{ $item['time_label'] }}">
                                            <span class="block truncate font-medium text-ink">{{ $item['title'] }}</span>
                                            <span class="block truncate text-[10px] text-secondary tabular-nums">{{ $item['time_label'] }}</span>
                                        </div>
                                    @endforeach
                                    @if ($cell['items']->count() > 3)
                                        <a href="{{ route('calendar.index', ['view' => 'agenda', 'date' => $cell['date']->toDateString(), 'category' => $category]) }}"
                                           class="block px-1 text-[10px] font-medium text-accent hover:underline">
                                            +{{ $cell['items']->count() - 3 }} lagi
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @elseif ($viewMode === 'week')
                <div class="grid grid-cols-1 gap-3 md:grid-cols-7">
                    @foreach ($weekDays as $day)
                        <x-ui.card class="{{ $day['is_today'] ? 'border-accent' : '' }}">
                            <div class="mb-2 border-b border-line pb-2">
                                <p class="text-[11px] font-semibold uppercase tracking-wider {{ $day['is_today'] ? 'text-accent' : 'text-secondary' }}">
                                    {{ $day['date']->translatedFormat('D') }}
                                </p>
                                <p class="text-sm font-semibold text-ink tabular-nums">
                                    {{ $day['date']->translatedFormat('d M') }}
                                </p>
                            </div>
                            @if ($day['items']->isEmpty())
                                <p class="text-xs text-muted">Tidak ada agenda.</p>
                            @else
                                <div class="space-y-2">
                                    @foreach ($day['items'] as $item)
                                        @php
                                            $borderTone = match ($item['category']) {
                                                'task_deadline' => 'border-l-warning',
                                                'practicum_schedule' => 'border-l-success',
                                                'class_schedule', 'academic_event' => 'border-l-accent',
                                                default => 'border-l-line-strong',
                                            };
                                        @endphp
                                        <div class="rounded border border-line border-l-2 {{ $borderTone }} bg-subtle/50 p-2 text-xs">
                                            <p class="font-medium text-ink {{ $item['is_completed'] ? 'line-through opacity-60' : '' }}">{{ $item['title'] }}</p>
                                            <p class="mt-0.5 text-[11px] text-secondary tabular-nums">{{ $item['time_label'] }}</p>
                                            <p class="mt-0.5 text-[10px] text-muted">{{ $item['category_label'] }}</p>
                                            @if ($item['is_editable'])
                                                <div class="mt-1.5 flex items-center gap-2">
                                                    <a href="{{ route('calendar.index', ['view' => $viewMode, 'date' => $anchorDate->toDateString(), 'edit_event' => $item['source_id']]) }}"
                                                       class="text-[10px] font-medium text-accent hover:underline">Edit</a>
                                                    <form method="POST" action="{{ route('calendar.destroy', $item['source_id']) }}" onsubmit="return confirm('Hapus agenda ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="redirect_view" value="{{ $viewMode }}">
                                                        <button type="submit" class="text-[10px] font-medium text-danger hover:underline">Hapus</button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>
            @else
                <x-ui.card>
                    @if ($agendaItems->isEmpty())
                        <x-ui.empty-state
                            title="Tidak ada agenda pada rentang 14 hari ini"
                            description="Tambahkan agenda pribadi atau sesi belajar dari panel di sebelah kanan."
                        />
                    @else
                        <div class="space-y-5">
                            @foreach ($agendaItems as $dateKey => $dayItems)
                                @php
                                    $dateObj = \Illuminate\Support\Carbon::parse($dateKey);
                                @endphp
                                <div>
                                    <h3 class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-secondary">
                                        <span>{{ $dateObj->translatedFormat('l, d M Y') }}</span>
                                        @if ($dateKey === now()->toDateString())
                                            <x-ui.badge variant="primary">Hari Ini</x-ui.badge>
                                        @endif
                                    </h3>
                                    <div class="divide-y divide-line rounded-md border border-line bg-surface">
                                        @foreach ($dayItems as $item)
                                            <div class="flex flex-wrap items-start justify-between gap-3 px-4 py-3">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="text-xs font-medium text-secondary tabular-nums">{{ $item['time_label'] }}</span>
                                                        <x-ui.badge variant="neutral">{{ $item['category_label'] }}</x-ui.badge>
                                                        @if ($item['is_completed'])
                                                            <x-ui.badge variant="success">Selesai</x-ui.badge>
                                                        @endif
                                                    </div>
                                                    <p class="mt-1 text-sm font-medium text-ink {{ $item['is_completed'] ? 'line-through opacity-60' : '' }}">
                                                        {{ $item['title'] }}
                                                    </p>
                                                    @if ($item['location'] || $item['description'])
                                                        <p class="mt-0.5 text-xs text-secondary">
                                                            {{ collect([$item['location'], $item['description']])->filter()->implode(' • ') }}
                                                        </p>
                                                    @endif
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    @if ($item['route_url'])
                                                        <a href="{{ $item['route_url'] }}"
                                                           class="rounded border border-line px-2 py-1 text-[11px] font-medium text-ink hover:bg-subtle">
                                                            Buka Sumber
                                                        </a>
                                                    @endif
                                                    @if ($item['is_editable'])
                                                        <a href="{{ route('calendar.index', ['view' => 'agenda', 'date' => $anchorDate->toDateString(), 'edit_event' => $item['source_id']]) }}"
                                                           class="rounded border border-line px-2 py-1 text-[11px] font-medium text-accent hover:bg-subtle">
                                                            Edit
                                                        </a>
                                                        <form method="POST" action="{{ route('calendar.destroy', $item['source_id']) }}" onsubmit="return confirm('Hapus agenda ini?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <input type="hidden" name="redirect_view" value="agenda">
                                                            <button type="submit" class="rounded border border-line px-2 py-1 text-[11px] font-medium text-danger hover:bg-subtle">
                                                                Hapus
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>
            @endif
        </div>

        {{-- Right Panel: Create or Edit Event --}}
        <div>
            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">
                    {{ $editingEvent ? 'Edit Agenda Kalender' : 'Tambah Agenda / Sesi Belajar' }}
                </h2>
                <p class="mt-0.5 text-xs text-secondary">
                    Agenda kuliah &amp; deadline tugas otomatis tersinkron dari modulnya.
                </p>

                <form method="POST"
                      action="{{ $editingEvent ? route('calendar.update', $editingEvent) : route('calendar.store') }}"
                      class="mt-4 space-y-3">
                    @csrf
                    @if ($editingEvent)
                        @method('PUT')
                    @endif
                    <input type="hidden" name="redirect_view" value="{{ $viewMode }}">

                    <div>
                        <x-input-label for="title" value="Judul Agenda" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
                                      :value="old('title', $editingEvent?->title)" required placeholder="Contoh: Sesi Belajar Basis Data" />
                    </div>

                    <div>
                        <x-input-label for="event_type" value="Kategori" />
                        <select id="event_type" name="event_type" class="mt-1 block h-9 w-full">
                            @foreach ($eventTypeOptions as $typeKey => $typeLabel)
                                <option value="{{ $typeKey }}" @selected(old('event_type', $editingEvent?->event_type ?? 'study_session') === $typeKey)>
                                    {{ $typeLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="starts_at" value="Waktu Mulai" />
                        <x-text-input id="starts_at" name="starts_at" type="datetime-local" class="mt-1 block w-full"
                                      :value="old('starts_at', $editingEvent?->starts_at?->format('Y-m-d\TH:i') ?? $anchorDate->copy()->setTime(19, 0)->format('Y-m-d\TH:i'))" required />
                    </div>

                    <div>
                        <x-input-label for="ends_at" value="Waktu Selesai (Opsional)" />
                        <x-text-input id="ends_at" name="ends_at" type="datetime-local" class="mt-1 block w-full"
                                      :value="old('ends_at', $editingEvent?->ends_at?->format('Y-m-d\TH:i'))" />
                    </div>

                    <div>
                        <x-input-label for="related_course_id" value="Mata Kuliah Terkait (Opsional)" />
                        <select id="related_course_id" name="related_course_id" class="mt-1 block h-9 w-full">
                            <option value="">— Tidak ada —</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" @selected((int) old('related_course_id', $editingEvent?->related_course_id) === $course->id)>
                                    {{ $course->code ? $course->code.' — ' : '' }}{{ $course->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="related_task_id" value="Task Terkait (Opsional)" />
                        <select id="related_task_id" name="related_task_id" class="mt-1 block h-9 w-full">
                            <option value="">— Tidak ada —</option>
                            @foreach ($tasks as $task)
                                <option value="{{ $task->id }}" @selected((int) old('related_task_id', $editingEvent?->related_task_id) === $task->id)>
                                    {{ $task->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="related_practicum_class_id" value="Kelas Praktikum Terkait (Opsional)" />
                        <select id="related_practicum_class_id" name="related_practicum_class_id" class="mt-1 block h-9 w-full">
                            <option value="">— Tidak ada —</option>
                            @foreach ($practicumClasses as $pClass)
                                <option value="{{ $pClass->id }}" @selected((int) old('related_practicum_class_id', $editingEvent?->related_practicum_class_id) === $pClass->id)>
                                    {{ $pClass->name }} ({{ $pClass->subject->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-input-label for="description" value="Catatan (Opsional)" />
                        <textarea id="description" name="description" rows="2" class="mt-1 block w-full">{{ old('description', $editingEvent?->description) }}</textarea>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <x-primary-button type="submit">
                            {{ $editingEvent ? 'Simpan Perubahan' : 'Simpan Agenda' }}
                        </x-primary-button>
                        @if ($editingEvent)
                            <a href="{{ route('calendar.index', ['view' => $viewMode, 'date' => $anchorDate->toDateString()]) }}"
                               class="text-xs font-medium text-secondary hover:text-ink">
                                Batal
                            </a>
                        @endif
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
