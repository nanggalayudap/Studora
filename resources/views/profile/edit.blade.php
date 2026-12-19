<x-app-layout title="Profil Akun">
    <x-slot name="header">
        <x-ui.page-header
            title="Profil Akun Pemilik"
            subtitle="Perbarui nama, username, alamat email, dan kata sandi akun tunggal Studora."
        >
            <x-slot name="actions">
                <a href="{{ route('settings.index') }}"
                   class="inline-flex h-8 items-center rounded-md border border-line bg-surface px-3 text-xs font-medium text-ink transition-colors hover:bg-subtle">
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
            <div class="max-w-xl space-y-1.5">
                <h2 class="text-sm font-semibold text-ink">Perlindungan Akun Tunggal</h2>
                <p class="text-xs leading-relaxed text-secondary">
                    Studora dirancang untuk satu pengguna pemilik tanpa registrasi publik. Penghapusan akun tunggal dinonaktifkan dari antarmuka web untuk mencegah penguncian akses.
                </p>
            </div>
        </x-ui.card>
    </div>
</x-app-layout>
