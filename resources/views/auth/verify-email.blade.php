<x-guest-layout>
    <div class="mb-4 text-sm text-slate-600 dark:text-slate-400">
        Silakan verifikasi alamat email Anda melalui tautan yang telah dikirim. Jika belum menerima email, Anda dapat meminta pengiriman ulang di bawah ini.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 text-sm font-medium text-emerald-600 dark:text-emerald-400">
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                Kirim Ulang Verifikasi
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-md text-sm text-slate-600 underline hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
