<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <x-nadi.head-assets :title="$title ?? 'Captive Portal Hotspot'" />
    </head>
    <body class="min-h-screen font-sans antialiased">
        <x-nadi.animal-stage />

        <div class="relative z-10 flex min-h-screen flex-col justify-between px-4 py-6 sm:px-6 lg:px-8">
            <header class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3">
                <a href="{{ route('portal.login') }}">
                    <x-nadi.brand subtitle="Hotspot Captive Portal" />
                </a>

                <div class="flex items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="nb-btn nb-btn--ghost nb-btn--sm">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 12H5m7-7-7 7 7 7"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    <x-nadi.theme-toggle :compact="true" />
                </div>
            </header>

            <main class="mx-auto my-8 w-full max-w-lg">
                {{ $slot }}
            </main>

            <footer class="mx-auto flex w-full max-w-3xl flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-nadi-fog">
                <span>Jalur Akses Pengguna Hotspot · Terpisah dari Panel Administrator</span>
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" class="nb-link">Beranda</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="nb-link">Kembali ke Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="nb-link">Login Staf / Admin</a>
                    @endauth
                </div>
            </footer>
        </div>

        @livewireScripts
    </body>
</html>
