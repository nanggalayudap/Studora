<x-app-layout title="Pengaturan">
    <x-slot name="header">
        <x-ui.page-header
            title="Pengaturan Studora"
            subtitle="Kelola preferensi zona waktu, tampilan, Pomodoro, fitur AI, dan keamanan akun pemilik."
        >
            <x-slot name="actions">
                <a href="{{ route('profile.edit') }}"
                   class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    Edit Profil &amp; Kata Sandi
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    @if (session('status') === 'settings-updated')
        <x-ui.alert type="success">
            Pengaturan aplikasi berhasil disimpan.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Preferensi Aplikasi</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Pengaturan ini disimpan secara aman di database tanpa menyimpan secret atau API key.
                </p>

                <form method="POST" action="{{ route('settings.update') }}" class="mt-6 space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="timezone" value="Zona Waktu" />
                            <select id="timezone" name="timezone" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-xs focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                                @foreach ([
                                    'Asia/Jakarta' => 'WIB — Asia/Jakarta',
                                    'Asia/Makassar' => 'WITA — Asia/Makassar',
                                    'Asia/Jayapura' => 'WIT — Asia/Jayapura',
                                    'UTC' => 'UTC',
                                ] as $tz => $label)
                                    <option value="{{ $tz }}" @selected(old('timezone', $settings['timezone']) === $tz)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('timezone')" class="mt-1.5" />
                        </div>

                        <div>
                            <x-input-label for="theme" value="Tema Tampilan Default" />
                            <select id="theme" name="theme" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-xs focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                                <option value="system" @selected(old('theme', $settings['theme']) === 'system')>Ikuti Sistem</option>
                                <option value="light" @selected(old('theme', $settings['theme']) === 'light')>Terang (Light)</option>
                                <option value="dark" @selected(old('theme', $settings['theme']) === 'dark')>Gelap (Dark)</option>
                            </select>
                            <x-input-error :messages="$errors->get('theme')" class="mt-1.5" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <x-input-label for="practicum_default_max_score" value="Nilai Maksimum Default Praktikum" />
                            <x-text-input id="practicum_default_max_score" name="practicum_default_max_score" type="number" min="1" max="1000" class="mt-1 block w-full" :value="old('practicum_default_max_score', $settings['practicum_default_max_score'])" required />
                            <x-input-error :messages="$errors->get('practicum_default_max_score')" class="mt-1.5" />
                        </div>

                        <div class="flex items-center pt-6">
                            <label for="ai_enabled" class="inline-flex cursor-pointer items-center gap-3">
                                <input id="ai_enabled" name="ai_enabled" type="checkbox" value="1"
                                       class="rounded border-slate-300 text-indigo-600 shadow-xs focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-950"
                                       @checked(old('ai_enabled', $settings['ai_enabled']))>
                                <span>
                                    <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">Aktifkan Studora AI</span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">Menampilkan widget briefing &amp; asisten AI (butuh API key di .env).</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-5 dark:border-slate-800">
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Pengaturan Default Pomodoro</h3>
                        <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div>
                                <x-input-label for="pomodoro_focus_minutes" value="Fokus (mnt)" />
                                <x-text-input id="pomodoro_focus_minutes" name="pomodoro_focus_minutes" type="number" min="5" max="120" class="mt-1 block w-full" :value="old('pomodoro_focus_minutes', $settings['pomodoro_focus_minutes'])" required />
                                <x-input-error :messages="$errors->get('pomodoro_focus_minutes')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="pomodoro_short_break_minutes" value="Istirahat Pendek" />
                                <x-text-input id="pomodoro_short_break_minutes" name="pomodoro_short_break_minutes" type="number" min="1" max="60" class="mt-1 block w-full" :value="old('pomodoro_short_break_minutes', $settings['pomodoro_short_break_minutes'])" required />
                                <x-input-error :messages="$errors->get('pomodoro_short_break_minutes')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="pomodoro_long_break_minutes" value="Istirahat Panjang" />
                                <x-text-input id="pomodoro_long_break_minutes" name="pomodoro_long_break_minutes" type="number" min="5" max="90" class="mt-1 block w-full" :value="old('pomodoro_long_break_minutes', $settings['pomodoro_long_break_minutes'])" required />
                                <x-input-error :messages="$errors->get('pomodoro_long_break_minutes')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="pomodoro_sessions_before_long_break" value="Sesi / Siklus" />
                                <x-text-input id="pomodoro_sessions_before_long_break" name="pomodoro_sessions_before_long_break" type="number" min="1" max="10" class="mt-1 block w-full" :value="old('pomodoro_sessions_before_long_break', $settings['pomodoro_sessions_before_long_break'])" required />
                                <x-input-error :messages="$errors->get('pomodoro_sessions_before_long_break')" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit"
                                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-500">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Akun Pemilik</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Nama</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Username</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $user->username ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">Email</dt>
                        <dd class="font-medium text-slate-900 dark:text-slate-100">{{ $user->email }}</dd>
                    </div>
                </dl>
                <div class="mt-5">
                    <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                        Ubah profil atau kata sandi &rarr;
                    </a>
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Status Sistem &amp; Keamanan</h2>
                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Driver Database</dt>
                        <dd><x-ui.badge variant="success">{{ strtoupper($systemInfo['database_driver']) }}</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">Registrasi Publik</dt>
                        <dd><x-ui.badge variant="neutral">Dinonaktifkan</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500 dark:text-slate-400">OpenRouter API Key</dt>
                        <dd>
                            <x-ui.badge :variant="$systemInfo['openrouter_configured'] ? 'success' : 'warning'">
                                {{ $systemInfo['openrouter_configured'] ? 'Terkonfigurasi (.env)' : 'Belum diatur' }}
                            </x-ui.badge>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 dark:text-slate-400">Model OpenRouter (.env)</dt>
                        <dd class="mt-1 truncate font-mono text-[11px] text-slate-700 dark:text-slate-300">{{ $systemInfo['openrouter_model'] }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
