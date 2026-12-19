<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-base font-semibold text-ink">Atur Ulang Kata Sandi</h1>
        <p class="mt-1 text-xs leading-relaxed text-secondary">
            Masukkan email pemilik untuk menerima tautan reset, atau gunakan perintah <code class="rounded bg-subtle px-1 py-0.5 text-[11px] text-ink">php artisan studora:reset-password</code> di terminal lokal.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div class="flex items-center justify-between pt-1">
            <a href="{{ route('login') }}" class="text-xs text-secondary hover:text-ink">
                &larr; Kembali ke login
            </a>
            <x-primary-button>
                Kirim Tautan
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
