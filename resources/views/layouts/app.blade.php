@php
    $appTheme = \App\Models\AppSetting::getValue('theme', 'dark');
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title . ' — ' . config('app.name', 'Studora') : config('app.name', 'Studora') }}</title>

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
    <body class="min-h-full bg-canvas font-sans text-ink antialiased"
          x-data="{
              mobileSidebarOpen: false,
              isDark: document.documentElement.classList.contains('dark'),
              toggleTheme() {
                  this.isDark = !this.isDark;
                  document.documentElement.classList.toggle('dark', this.isDark);
                  localStorage.setItem('studora-theme', this.isDark ? 'dark' : 'light');
                  window.dispatchEvent(new CustomEvent('studora-theme-changed', { detail: { isDark: this.isDark } }));
              }
          }">
        <div class="flex min-h-screen">
            {{-- Desktop Sidebar --}}
            <aside class="hidden lg:flex lg:w-60 lg:shrink-0 lg:flex-col lg:border-r lg:border-line lg:bg-sidebar">
                <div class="flex h-14 items-center border-b border-line px-4">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-ink">
                        <x-application-logo class="h-6 w-6 shrink-0 text-accent" />
                        <span class="text-sm font-semibold tracking-tight">{{ config('app.name', 'Studora') }}</span>
                    </a>
                </div>

                @include('layouts.navigation')

                <div class="border-t border-line px-4 py-3">
                    <p class="truncate text-xs font-medium text-ink">{{ Auth::user()->name }}</p>
                    <p class="truncate text-[11px] text-muted">{{ Auth::user()->email }}</p>
                </div>
            </aside>

            {{-- Mobile Sidebar Drawer --}}
            <div x-show="mobileSidebarOpen" x-cloak class="fixed inset-0 z-50 flex lg:hidden" role="dialog" aria-modal="true">
                <div x-show="mobileSidebarOpen"
                     x-transition:enter="transition-opacity ease-linear duration-150"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-linear duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="mobileSidebarOpen = false"
                     class="fixed inset-0 bg-black/40"></div>

                <aside x-show="mobileSidebarOpen"
                       x-transition:enter="transition ease-out duration-150 transform"
                       x-transition:enter-start="-translate-x-full"
                       x-transition:enter-end="translate-x-0"
                       x-transition:leave="transition ease-in duration-150 transform"
                       x-transition:leave-start="translate-x-0"
                       x-transition:leave-end="-translate-x-full"
                       class="relative flex w-64 max-w-[85vw] flex-col border-r border-line bg-sidebar">
                    <div class="flex h-14 items-center justify-between border-b border-line px-4">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-ink">
                            <x-application-logo class="h-6 w-6 text-accent" />
                            <span class="text-sm font-semibold tracking-tight">{{ config('app.name', 'Studora') }}</span>
                        </a>
                        <button type="button" @click="mobileSidebarOpen = false" class="rounded-md p-1 text-secondary hover:bg-subtle hover:text-ink">
                            <span class="sr-only">Tutup menu</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    @include('layouts.navigation')
                </aside>
            </div>

            {{-- Main Content Column --}}
            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-4 border-b border-line bg-surface px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" @click="mobileSidebarOpen = true"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-md text-secondary hover:bg-subtle hover:text-ink lg:hidden">
                            <span class="sr-only">Buka menu</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <span class="hidden text-xs tabular-nums text-secondary sm:inline">
                            {{ \App\Support\Formatters::fullDate() }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="toggleTheme()" title="Ganti Mode Malam / Mode Terang"
                                class="inline-flex h-8 items-center gap-1.5 rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-secondary transition-colors hover:bg-subtle hover:text-ink">
                            <svg x-show="!isDark" x-cloak class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                            </svg>
                            <svg x-show="isDark" x-cloak class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <circle cx="12" cy="12" r="4" />
                                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                            </svg>
                            <span class="hidden sm:inline" x-text="isDark ? 'Mode Malam' : 'Mode Terang'">Mode Malam</span>
                        </button>

                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button type="button" class="inline-flex h-8 items-center gap-1.5 rounded-md border border-line bg-surface px-2.5 text-xs font-medium text-ink transition-colors hover:bg-subtle">
                                    <span class="max-w-[130px] truncate">{{ Auth::user()->name }}</span>
                                    <svg class="h-3.5 w-3.5 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('profile.edit')">
                                    Profil Akun
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('settings.index')">
                                    Pengaturan
                                </x-dropdown-link>
                                <div class="my-1 border-t border-line"></div>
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
                    <div class="mx-auto max-w-6xl space-y-6">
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
