@php
    $academicActive = request()->routeIs('academic.*');
    $practicumActive = request()->routeIs('practicum.*');
    $itemBase = 'flex items-center gap-2.5 rounded-md px-2.5 py-1.5 text-[13px] transition-colors';
    $itemActive = 'bg-accent-soft text-ink font-medium';
    $itemInactive = 'text-secondary hover:bg-subtle hover:text-ink';
@endphp

<nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-3" aria-label="Navigasi Utama">
    {{-- Dashboard --}}
    <a href="{{ route('dashboard') }}"
       class="{{ $itemBase }} {{ request()->routeIs('dashboard') ? $itemActive : $itemInactive }}">
        <svg class="h-4 w-4 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
            <rect width="7" height="9" x="3" y="3" rx="1" />
            <rect width="7" height="5" x="14" y="3" rx="1" />
            <rect width="7" height="9" x="14" y="12" rx="1" />
            <rect width="7" height="5" x="3" y="16" rx="1" />
        </svg>
        <span>Beranda</span>
    </a>

    {{-- Kuliah (Academic) --}}
    <div x-data="{ open: @json($academicActive) }" class="space-y-0.5">
        <button type="button" @click="open = !open"
                class="{{ $itemBase }} w-full justify-between {{ $academicActive ? 'text-ink font-medium' : $itemInactive }}">
            <span class="flex items-center gap-2.5">
                <svg class="h-4 w-4 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 10v6M2 10l10-5 10 5-10 5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12v5c3 3 9 3 12 0v-5" />
                </svg>
                <span>Kuliah &amp; IPK</span>
            </span>
            <svg class="h-3.5 w-3.5 text-muted transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
            </svg>
        </button>

        <div x-show="open" x-cloak class="space-y-0.5 ps-6">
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

    {{-- Tasks --}}
    <a href="{{ route('tasks.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('tasks.*') ? $itemActive : $itemInactive }}">
        <svg class="h-4 w-4 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 11l3 3L22 4" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
        </svg>
        <span>Daftar Tugas</span>
    </a>

    {{-- Calendar --}}
    <a href="{{ route('calendar.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('calendar.*') ? $itemActive : $itemInactive }}">
        <svg class="h-4 w-4 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
            <rect width="18" height="18" x="3" y="4" rx="2" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 2v4M8 2v4M3 10h18" />
        </svg>
        <span>Kalender</span>
    </a>

    {{-- Practicum --}}
    <div x-data="{ open: @json($practicumActive) }" class="space-y-0.5">
        <button type="button" @click="open = !open"
                class="{{ $itemBase }} w-full justify-between {{ $practicumActive ? 'text-ink font-medium' : $itemInactive }}">
            <span class="flex items-center gap-2.5">
                <svg class="h-4 w-4 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 3h6M10 3v5.5L5.5 17A2 2 0 0 0 7.2 20h9.6a2 2 0 0 0 1.7-3L14 8.5V3" />
                </svg>
                <span>Asisten Praktikum</span>
            </span>
            <svg class="h-3.5 w-3.5 text-muted transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
            </svg>
        </button>

        <div x-show="open" x-cloak class="space-y-0.5 ps-6">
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

    {{-- Pomodoro --}}
    <a href="{{ route('pomodoro.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('pomodoro.*') ? $itemActive : $itemInactive }}">
        <svg class="h-4 w-4 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
            <circle cx="12" cy="13" r="8" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4l2.5 1.5M9 2h6" />
        </svg>
        <span>Timer Fokus</span>
    </a>

    {{-- Studora AI --}}
    <a href="{{ route('ai.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('ai.*') ? $itemActive : $itemInactive }}">
        <svg class="h-4 w-4 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
        </svg>
        <span>Tanya AI</span>
    </a>

    {{-- Settings --}}
    <a href="{{ route('settings.index') }}"
       class="{{ $itemBase }} {{ request()->routeIs('settings.*') || request()->routeIs('profile.*') ? $itemActive : $itemInactive }}">
        <svg class="h-4 w-4 shrink-0 text-secondary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" />
            <circle cx="12" cy="12" r="3" />
        </svg>
        <span>Pengaturan</span>
    </a>
</nav>
