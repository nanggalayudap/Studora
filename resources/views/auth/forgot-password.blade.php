<x-guest-layout>
    <div class="mb-5">
        <h1 class="text-lg font-bold text-slate-900 dark:text-white">Atur Ulang Kata Sandi</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            Masukkan alamat email pemilik untuk menerima tautan atur ulang kata sandi. Jika email belum dikonfigurasi, gunakan perintah <code class="rounded bg-slate-100 px-1 py-0.5 text-xs dark:bg-slate-800">php artisan studora:reset-password</code> di terminal.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('login') }}" class="text-sm text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200">
                &larr; Kembali ke login
            </a>
            <x-primary-button>
                Kirim Tautan Reset
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
