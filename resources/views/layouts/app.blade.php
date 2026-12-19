@php
    $appTheme = \App\Models\AppSetting::getValue('theme', 'system');
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' — ' . config('app.name', 'Studora') : config('app.name', 'Studora') }}</title>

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
    <body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100"
          x-data="{
              mobileSidebarOpen: false,
              isDark: document.documentElement.classList.contains('dark'),
              toggleTheme() {
                  this.isDark = !this.isDark;
                  document.documentElement.classList.toggle('dark', this.isDark);
                  localStorage.setItem('studora-theme', this.isDark ? 'dark' : 'light');
              }
          }">
        <div class="flex min-h-screen">
            {{-- Desktop Sidebar --}}
            <aside class="hidden lg:flex lg:w-64 lg:shrink-0 lg:flex-col lg:border-r lg:border-slate-200/80 lg:bg-white dark:lg:border-slate-800 dark:lg:bg-slate-900">
                <div class="flex h-16 items-center gap-3 border-b border-slate-200/80 px-5 dark:border-slate-800">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <x-application-logo class="h-8 w-8 shrink-0" />
                        <div>
                            <span class="block text-base font-bold tracking-tight text-slate-900 dark:text-white">{{ config('app.name', 'Studora') }}</span>
                            <span class="block text-[11px] leading-none text-slate-500 dark:text-slate-400">Personal Workspace</span>
                        </div>
                    </a>
                </div>

                @include('layouts.navigation')

                <div class="border-t border-slate-200/80 p-3 dark:border-slate-800">
                    <div class="flex items-center gap-2.5 rounded-lg bg-slate-50 px-3 py-2 dark:bg-slate-800/60">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-semibold text-white">
                            {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-200">{{ Auth::user()->name }}</p>
                            <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ Auth::user()->email }}</p>
                        </div>
                    </div>
                </div>
            </aside>

            {{-- Mobile Sidebar Drawer --}}
            <div x-show="mobileSidebarOpen" x-cloak class="fixed inset-0 z-50 flex lg:hidden" role="dialog" aria-modal="true">
                <div x-show="mobileSidebarOpen"
                     x-transition:enter="transition-opacity ease-linear duration-200"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-linear duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="mobileSidebarOpen = false"
                     class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

                <aside x-show="mobileSidebarOpen"
                       x-transition:enter="transition ease-in-out duration-200 transform"
                       x-transition:enter-start="-translate-x-full"
                       x-transition:enter-end="translate-x-0"
                       x-transition:leave="transition ease-in-out duration-200 transform"
                       x-transition:leave-start="translate-x-0"
                       x-transition:leave-end="-translate-x-full"
                       class="relative flex w-72 max-w-[85vw] flex-col bg-white shadow-xl dark:bg-slate-900">
                    <div class="flex h-16 items-center justify-between border-b border-slate-200/80 px-5 dark:border-slate-800">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                            <x-application-logo class="h-8 w-8" />
                            <span class="text-base font-bold text-slate-900 dark:text-white">{{ config('app.name', 'Studora') }}</span>
                        </a>
                        <button type="button" @click="mobileSidebarOpen = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">
                            <span class="sr-only">Tutup menu</span>
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    @include('layouts.navigation')
                </aside>
            </div>

            {{-- Main Content Column --}}
            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200/80 bg-white/90 px-4 backdrop-blur-md dark:border-slate-800 dark:bg-slate-900/90 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" @click="mobileSidebarOpen = true"
                                class="inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800">
                            <span class="sr-only">Buka menu</span>
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <div class="hidden sm:flex sm:items-center sm:gap-2 text-xs text-slate-500 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                {{ \App\Support\Formatters::fullDate() }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <button type="button" @click="toggleTheme()" title="Ganti tema tampilan"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                            <svg x-show="!isDark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                            </svg>
                            <svg x-show="isDark" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                            </svg>
                        </button>

                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                    <span class="max-w-[120px] truncate">{{ Auth::user()->name }}</span>
                                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('profile.edit')">
                                    Profil Akun
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('settings.index')">
                                    Pengaturan Aplikasi
                                </x-dropdown-link>
                                <div class="my-1 border-t border-slate-100 dark:border-slate-700"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')"
                                            onclick="event.preventDefault(); this.closest('form').submit();">
                                        Keluar
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </header>

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-7xl space-y-6">
                        @isset($header)
                            {{ $header }}
                        @endisset

                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
        @livewireScripts
    </body>
</html>
