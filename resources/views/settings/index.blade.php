<x-app-layout title="Pengaturan">
    <x-slot name="header">
        <x-ui.page-header
            title="Pengaturan Studora"
            subtitle="Kelola preferensi zona waktu, tampilan, Pomodoro, fitur AI, dan informasi akun pemilik."
        >
            <x-slot name="actions">
                <a href="{{ route('profile.edit') }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                    Edit Profil &amp; Kata Sandi
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    @if (session('status') === 'settings-updated')
        <script>
            (() => {
                const selectedTheme = @json($settings['theme']);
                if (selectedTheme === 'dark' || selectedTheme === 'light') {
                    localStorage.setItem('studora-theme', selectedTheme);
                    document.documentElement.classList.toggle('dark', selectedTheme === 'dark');
                } else {
                    localStorage.removeItem('studora-theme');
                    document.documentElement.classList.toggle('dark', window.matchMedia('(prefers-color-scheme: dark)').matches);
                }
            })();
        </script>
        <x-ui.alert type="success">
            Pengaturan aplikasi berhasil disimpan.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Preferensi Aplikasi</h2>
                <p class="mt-0.5 text-xs text-secondary">
                    Disimpan di database tanpa menyimpan API key atau secret.
                </p>

                <form method="POST" action="{{ route('settings.update') }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="timezone" value="Zona Waktu" />
                            <select id="timezone" name="timezone" class="mt-1 block h-9 w-full">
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
                            <select id="theme" name="theme" class="mt-1 block h-9 w-full">
                                <option value="dark" @selected(old('theme', $settings['theme']) === 'dark')>Mode Malam / Gelap (Default)</option>
                                <option value="light" @selected(old('theme', $settings['theme']) === 'light')>Mode Terang (Light)</option>
                                <option value="system" @selected(old('theme', $settings['theme']) === 'system')>Ikuti Sistem Perangkat</option>
                            </select>
                            <x-input-error :messages="$errors->get('theme')" class="mt-1.5" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="practicum_default_max_score" value="Nilai Maksimum Default Praktikum" />
                            <x-text-input id="practicum_default_max_score" name="practicum_default_max_score" type="number" min="1" max="1000" class="mt-1 block w-full tabular-nums" :value="old('practicum_default_max_score', $settings['practicum_default_max_score'])" required />
                            <x-input-error :messages="$errors->get('practicum_default_max_score')" class="mt-1.5" />
                        </div>

                        <div class="flex items-start pt-5">
                            <label for="ai_enabled" class="inline-flex cursor-pointer items-start gap-2.5">
                                <input id="ai_enabled" name="ai_enabled" type="checkbox" value="1"
                                       class="mt-0.5 rounded border-line bg-surface text-accent focus:ring-accent"
                                       @checked(old('ai_enabled', $settings['ai_enabled']))>
                                <span>
                                    <span class="block text-xs font-medium text-ink">Aktifkan Studora AI</span>
                                    <span class="block text-[11px] text-secondary">Menampilkan asisten AI &amp; analitik (butuh API key di .env).</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="ai_model" value="Model OpenRouter Pilihan" />
                        <select id="ai_model" name="ai_model" class="mt-1 block h-9 w-full font-mono text-xs">
                            @foreach ($presetModels as $modelId => $modelDesc)
                                <option value="{{ $modelId }}" @selected(old('ai_model', $settings['ai_model']) === $modelId)>
                                    {{ $modelId }} — {{ $modelDesc }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-secondary">
                            Catatan: Ketersediaan dan rate limit model gratis di OpenRouter dapat berubah sewaktu-waktu.
                        </p>
                        <x-input-error :messages="$errors->get('ai_model')" class="mt-1" />
                    </div>

                    <div class="border-t border-line pt-5">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-secondary">Pengaturan Default Pomodoro</h3>
                        <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div>
                                <x-input-label for="pomodoro_focus_minutes" value="Fokus (mnt)" />
                                <x-text-input id="pomodoro_focus_minutes" name="pomodoro_focus_minutes" type="number" min="5" max="120" class="mt-1 block w-full tabular-nums" :value="old('pomodoro_focus_minutes', $settings['pomodoro_focus_minutes'])" required />
                                <x-input-error :messages="$errors->get('pomodoro_focus_minutes')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="pomodoro_short_break_minutes" value="Istirahat Pendek" />
                                <x-text-input id="pomodoro_short_break_minutes" name="pomodoro_short_break_minutes" type="number" min="1" max="60" class="mt-1 block w-full tabular-nums" :value="old('pomodoro_short_break_minutes', $settings['pomodoro_short_break_minutes'])" required />
                                <x-input-error :messages="$errors->get('pomodoro_short_break_minutes')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="pomodoro_long_break_minutes" value="Istirahat Panjang" />
                                <x-text-input id="pomodoro_long_break_minutes" name="pomodoro_long_break_minutes" type="number" min="5" max="90" class="mt-1 block w-full tabular-nums" :value="old('pomodoro_long_break_minutes', $settings['pomodoro_long_break_minutes'])" required />
                                <x-input-error :messages="$errors->get('pomodoro_long_break_minutes')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="pomodoro_sessions_before_long_break" value="Sesi / Siklus" />
                                <x-text-input id="pomodoro_sessions_before_long_break" name="pomodoro_sessions_before_long_break" type="number" min="1" max="10" class="mt-1 block w-full tabular-nums" :value="old('pomodoro_sessions_before_long_break', $settings['pomodoro_sessions_before_long_break'])" required />
                                <x-input-error :messages="$errors->get('pomodoro_sessions_before_long_break')" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-1">
                        <x-primary-button>Simpan Pengaturan</x-primary-button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card padding="p-0">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Akun Pemilik</h2>
                </div>
                <dl class="divide-y divide-line px-5 text-xs">
                    <div class="py-2.5">
                        <dt class="text-secondary">Nama</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $user->name }}</dd>
                    </div>
                    <div class="py-2.5">
                        <dt class="text-secondary">Username</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $user->username ?? '-' }}</dd>
                    </div>
                    <div class="py-2.5">
                        <dt class="text-secondary">Email</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $user->email }}</dd>
                    </div>
                </dl>
                <div class="border-t border-line px-5 py-3">
                    <a href="{{ route('profile.edit') }}" class="text-xs font-medium text-accent hover:underline">
                        Ubah profil atau kata sandi &rarr;
                    </a>
                </div>
            </x-ui.card>

            <x-ui.card padding="p-0">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">Status Koneksi &amp; Keamanan</h2>
                </div>
                <dl class="divide-y divide-line px-5 text-xs">
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-secondary">Penyimpanan Data</dt>
                        <dd><x-ui.badge variant="success">{{ strtoupper($systemInfo['database_driver']) }}</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-secondary">Pendaftaran Umum</dt>
                        <dd><x-ui.badge variant="neutral">Terkunci (Privat)</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-secondary">Kunci AI (OpenRouter)</dt>
                        <dd>
                            <x-ui.badge :variant="$systemInfo['openrouter_configured'] ? 'success' : 'warning'">
                                {{ $systemInfo['openrouter_configured'] ? 'Aktif' : 'Belum diisi' }}
                            </x-ui.badge>
                        </dd>
                    </div>
                    <div class="py-2.5">
                        <dt class="text-secondary">Model AI Aktif</dt>
                        <dd class="mt-0.5 truncate font-mono text-[11px] text-ink">{{ $systemInfo['openrouter_model'] }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
