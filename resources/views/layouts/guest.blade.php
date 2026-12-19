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
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />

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
    <body class="min-h-full bg-canvas font-sans text-ink antialiased">
        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-ink">
                <x-application-logo class="h-8 w-8 text-accent" />
                <span class="text-lg font-semibold tracking-tight">{{ config('app.name', 'Studora') }}</span>
            </a>

            <div class="mt-6 w-full max-w-sm rounded-lg border border-line bg-surface p-6 sm:p-7">
                {{ $slot }}
            </div>

            <p class="mt-5 text-center text-xs text-muted">
                Akses privat pemilik &bull; {{ \App\Support\Formatters::fullDate() }}
            </p>
        </div>
        @livewireScripts
    </body>
</html>
