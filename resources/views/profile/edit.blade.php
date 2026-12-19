<x-app-layout title="Profil Akun">
    <x-slot name="header">
        <x-ui.page-header
            title="Profil Akun Pemilik"
            subtitle="Perbarui nama, username, alamat email, dan kata sandi akun tunggal Studora."
        >
            <x-slot name="actions">
                <a href="{{ route('settings.index') }}"
                   class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    &larr; Kembali ke Pengaturan
                </a>
            </x-slot>
        </x-ui.page-header>
    </x-slot>

    <div class="space-y-6">
        <x-ui.card>
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="max-w-xl space-y-2">
                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Perlindungan Akun Tunggal</h2>
                <p class="text-sm text-slate-600 dark:text-slate-400">
                    Studora dirancang untuk satu pengguna pemilik tanpa registrasi publik. Untuk mencegah penguncian akses secara tidak sengaja, penghapusan akun tunggal dinonaktifkan dari antarmuka web.
                </p>
            </div>
        </x-ui.card>
    </div>
</x-app-layout>
