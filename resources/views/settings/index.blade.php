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
        <x-ui.alert type="success">
            Pengaturan aplikasi berhasil disimpan.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card>
                <h2 class="text-sm font-semibold text-ink">Preferensi Aplikasi</h2>

                <form method="POST" action="{{ route('settings.update') }}" class="mt-4 space-y-5">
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
                            <x-input-label for="practicum_default_max_score" value="Nilai Maksimum Default Praktikum" />
                            <x-text-input id="practicum_default_max_score" name="practicum_default_max_score" type="number" min="1" max="1000" class="mt-1 block w-full tabular-nums" :value="old('practicum_default_max_score', $settings['practicum_default_max_score'])" required />
                            <x-input-error :messages="$errors->get('practicum_default_max_score')" class="mt-1.5" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="flex items-center pt-1">
                            <label for="ai_enabled" class="inline-flex cursor-pointer items-center gap-2.5">
                                <input id="ai_enabled" name="ai_enabled" type="checkbox" value="1"
                                       class="rounded border-line bg-surface text-accent focus:ring-accent"
                                       @checked(old('ai_enabled', $settings['ai_enabled']))>
                                <span class="text-xs font-medium text-ink">Aktifkan Asisten AI</span>
                            </label>
                        </div>

                        <div>
                            <x-input-label for="ai_model" value="Model AI" />
                            <select id="ai_model" name="ai_model" class="mt-1 block h-9 w-full font-mono text-xs">
                                <option value="" @selected(old('ai_model', $settings['ai_model']) === '' || old('ai_model', $settings['ai_model']) === 'auto')>
                                    Otomatis (Fallback Dinamis)
                                </option>
                                @foreach ($presetModels as $modelId => $modelDesc)
                                    <option value="{{ $modelId }}" @selected(old('ai_model', $settings['ai_model']) === $modelId)>
                                        {{ $modelId }} — {{ $modelDesc }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('ai_model')" class="mt-1" />
                        </div>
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
                        Ubah profil atau kata sandi
                    </a>
                </div>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
