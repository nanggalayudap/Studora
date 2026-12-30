@php
    $academicActive = request()->routeIs('academic.*');
    $practicumActive = request()->routeIs('practicum.*');
    $itemBase = 'flex items-center justify-between rounded-md px-2.5 py-1.5 text-[13px] transition-colors';
    $itemActive = 'bg-accent-soft text-ink font-medium';
    $itemInactive = 'text-secondary hover:bg-subtle hover:text-ink';
@endphp

<nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-3" aria-label="Navigasi Utama">
    <a href="{{ route('dashboard') }}"
       class="{{ $itemBase }} {{ request()->routeIs('dashboard') ? $itemActive : $itemInactive }}">
        <span>Beranda</span>
    </a>

    <div x-data="{ open: @json($academicActive) }" class="space-y-0.5">
        <button type="button" @click="open = !open"
                class="{{ $itemBase }} w-full {{ $academicActive ? 'text-ink font-medium' : $itemInactive }}">
            <span>Kuliah &amp; IPK</span>
            <span class="text-xs text-muted" x-text="open ? '−' : '+'"></span>
        </button>

        <div x-show="open" x-cloak class="space-y-0.5 ps-3">
            @foreach ([
                'academic.overview' => 'Ringkasan Kuliah',
                'academic.semesters' => 'Semester',
                'academic.courses' => 'Mata Kuliah',
                'academic.schedules' => 'Jadwal Kuliah',
                'academic.grades' => 'Nilai & IPS/IPK',
                'academic.gpa-target' => 'Simulasi Target IPK',
            ] as $route => $label)
                <a href="{{ route($route) }}"
                   class="block rounded-md px-2.5 py-1.5 text-xs transition-colors {{ request()->routeIs($route) ? $itemActive : $itemInactive }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <a href="{{ route('tasks.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('tasks.*') ? $itemActive : $itemInactive }}">
        <span>Daftar Tugas</span>
    </a>

    <a href="{{ route('calendar.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('calendar.*') ? $itemActive : $itemInactive }}">
        <span>Kalender</span>
    </a>

    <div x-data="{ open: @json($practicumActive) }" class="space-y-0.5">
        <button type="button" @click="open = !open"
                class="{{ $itemBase }} w-full {{ $practicumActive ? 'text-ink font-medium' : $itemInactive }}">
            <span>Asisten Praktikum</span>
            <span class="text-xs text-muted" x-text="open ? '−' : '+'"></span>
        </button>

        <div x-show="open" x-cloak class="space-y-0.5 ps-3">
            @foreach ([
                'practicum.overview' => 'Ringkasan Praktikum',
                'practicum.periods' => '1. Periode',
                'practicum.subjects' => '2. Mata Praktikum',
                'practicum.classes' => '3. Kelas & Peserta',
                'practicum.practicants' => '4. Data Praktikan',
                'practicum.modules' => '5. Modul & Komponen Nilai',
                'practicum.scores' => '6. Input Nilai',
                'practicum.grading' => '7. Bobot & Nilai Akhir',
                'practicum.adjustments' => '8. Katrol Nilai',
                'practicum.analytics' => '9. Statistik & Ranking',
                'practicum.exports' => '10. Unduh Laporan',
            ] as $route => $label)
                <a href="{{ route($route) }}"
                   class="block rounded-md px-2.5 py-1.5 text-xs transition-colors {{ request()->routeIs($route) ? $itemActive : $itemInactive }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <a href="{{ route('pomodoro.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('pomodoro.*') ? $itemActive : $itemInactive }}">
        <span>Timer Fokus</span>
    </a>

    <a href="{{ route('ai.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('ai.*') ? $itemActive : $itemInactive }}">
        <span>Tanya AI</span>
    </a>

    <a href="{{ route('settings.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('settings.*') || request()->routeIs('profile.*') ? $itemActive : $itemInactive }}">
        <span>Pengaturan</span>
    </a>
</nav>
