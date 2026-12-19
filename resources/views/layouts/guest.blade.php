@php
    $appTheme = \App\Models\AppSetting::getValue('theme', 'system');
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Studora') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        <script>
            (() => {
                const stored = localStorage.getItem('studora-theme') || @json($appTheme);
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (stored === 'system' && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <x-application-logo class="h-10 w-10 shadow-sm" />
                <div>
                    <span class="block text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ config('app.name', 'Studora') }}</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">Personal Academic &amp; Practicum Hub</span>
                </div>
            </a>

            <div class="mt-7 w-full max-w-md rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-xs text-slate-500 dark:text-slate-400">
                Akses privat pemilik tunggal &bull; {{ \App\Support\Formatters::fullDate() }}
            </p>
        </div>
        @livewireScripts
    </body>
</html>
