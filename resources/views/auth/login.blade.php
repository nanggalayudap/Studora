<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-base font-semibold text-ink">Masuk ke Studora</h1>
        <p class="mt-1 text-xs leading-relaxed text-secondary">
            Gunakan email atau username pemilik untuk mengakses workspace pribadi Anda.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email atau Username" />
            <x-text-input id="email" class="mt-1 block w-full" type="text" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com atau username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <x-input-label for="password" value="Kata Sandi" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex items-center justify-between pt-0.5">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-line bg-surface text-accent focus:ring-accent" name="remember">
                <span class="ms-2 text-xs text-secondary">Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-xs font-medium text-accent hover:underline" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <div class="pt-1">
            <x-primary-button class="w-full">
                Masuk
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
