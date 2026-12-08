<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <x-nadi.head-assets :title="$title ?? 'Autentikasi Staf & Admin'" />
    </head>
    <body class="min-h-screen font-sans antialiased">
        <x-nadi.animal-stage />

        <div class="relative z-10 flex min-h-screen flex-col justify-between px-4 py-6 sm:px-6 lg:px-8">
            <header class="mx-auto flex w-full max-w-5xl items-center justify-between gap-4">
                <a href="{{ url('/') }}">
                    <x-nadi.brand subtitle="Gerbang Administrator" />
                </a>

                <div class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('home') }}" class="nb-btn nb-btn--ghost nb-btn--sm">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 12H5m7-7-7 7 7 7"/>
                        </svg>
                        <span>Beranda</span>
                    </a>
                    @if(Route::has('portal.login'))
                        <a href="{{ route('portal.login') }}" class="nb-btn nb-btn--ghost nb-btn--sm hidden sm:inline-flex">
                            Captive Portal Hotspot
                        </a>
                    @endif
                    <x-nadi.theme-toggle />
                </div>
            </header>

            <main class="mx-auto my-8 w-full max-w-md">
                <div class="nb-portal-card p-6 sm:p-8">
                    <div class="mb-6">
                        <span class="nb-kicker">Akses Ruang Kendali</span>
                        <h1 class="nb-heading mt-2">
                            {{ $heading ?? 'Otorisasi Staf Nadi Bayang' }}
                        </h1>
                        @isset($subheading)
                            <p class="mt-1.5 text-sm text-slate-600 dark:text-nadi-fog">
                                {{ $subheading }}
                            </p>
                        @endisset
                    </div>

                    {{ $slot }}
                </div>
            </main>

            <footer class="mx-auto flex w-full max-w-5xl flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-nadi-fog">
                <span>Nadi Bayang · Smart Hotspot Management System (XI TKJ &amp; RPL)</span>
                @if(Route::has('portal.login'))
                    <a href="{{ route('portal.login') }}" class="nb-link sm:hidden">
                        Buka Captive Portal Hotspot →
                    </a>
                @endif
            </footer>
        </div>

        @livewireScripts
    </body>
</html>
