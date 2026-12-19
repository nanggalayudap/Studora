<x-guest-layout>
    <div class="mb-4 text-xs leading-relaxed text-secondary">
        Silakan verifikasi alamat email Anda melalui tautan yang telah dikirim. Jika belum menerima email, minta pengiriman ulang di bawah ini.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 text-xs font-medium text-success">
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>Kirim Ulang</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-xs text-secondary underline hover:text-ink">Keluar</button>
        </form>
    </div>
</x-guest-layout>
