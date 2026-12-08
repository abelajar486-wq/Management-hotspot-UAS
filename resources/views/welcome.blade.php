<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <x-nadi.head-assets title="Smart Hotspot Management System" />
    </head>
    <body class="min-h-screen font-sans antialiased">
        <x-nadi.animal-stage />

        <div class="relative z-10 flex min-h-screen flex-col justify-between px-4 py-6 sm:px-6 lg:px-8">
            <header class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4">
                <x-nadi.brand subtitle="Smart Hotspot Management" />

                <div class="flex items-center gap-2 sm:gap-3">
                    <x-nadi.theme-toggle />
                    @auth
                        <a href="{{ route('dashboard') }}" class="nb-btn nb-btn--primary nb-btn--sm">
                            Panel Admin
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="nb-btn nb-btn--primary nb-btn--sm">
                            Login Admin
                        </a>
                    @endauth
                </div>
            </header>

            <main class="mx-auto my-10 w-full max-w-6xl">
                <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
                    <div class="space-y-6 lg:col-span-7">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="nb-tag">Kolaborasi XI TKJ &amp; RPL</span>
                            <span class="nb-badge nb-badge--acid">
                                <span class="nb-dot bg-nadi-moss dark:bg-nadi-acid"></span>
                                Laravel 13 · Livewire 4 · Spatie
                            </span>
                        </div>

                        <h1 class="font-display text-5xl uppercase leading-[0.95] tracking-[0.02em] text-slate-900 sm:text-7xl dark:text-nadi-bone">
                            Denyut Jaringan <span class="nb-text-gradient">Nadi Bayang</span>
                        </h1>

                        <p class="max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg dark:text-nadi-fog">
                            Sistem kendali hotspot cerdas yang memantau denyut sesi aktif, manajemen voucher dan masa akses pengguna, pemutusan koneksi secara aman, serta gerbang Captive Portal terpisah — siap dihubungkan ke MikroTik RouterOS API.
                        </p>

                        <div class="flex flex-wrap items-center gap-3 pt-2">
                            @auth
                                <a href="{{ route('dashboard') }}" class="nb-btn nb-btn--primary">
                                    Masuk ke Dashboard Admin
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="nb-btn nb-btn--primary">
                                    Masuk Panel Administrator
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="nb-btn nb-btn--ghost">
                                        Daftar Staf / Auditor
                                    </a>
                                @endif
                            @endauth

                            @if (Route::has('portal.login'))
                                <a href="{{ route('portal.login') }}" class="nb-btn nb-btn--ghost">
                                    Buka Captive Portal Hotspot →
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="lg:col-span-5">
                        <div class="nb-panel nb-panel--accent p-6 sm:p-7 space-y-5">
                            <div class="flex items-center justify-between">
                                <span class="nb-kicker">Arsitektur Jalur Ganda</span>
                                <span class="nb-badge {{ config('hotspot.driver', 'mock') === 'mock' ? 'nb-badge--amber' : 'nb-badge--acid' }}">
                                    Driver: {{ strtoupper(config('hotspot.driver', 'mock')) }}
                                </span>
                            </div>

                            <div class="space-y-3">
                                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                                    <div class="flex items-center justify-between">
                                        <span class="font-mono text-xs font-semibold uppercase tracking-wider text-slate-900 dark:text-nadi-bone">
                                            01 · Konsol Administrator
                                        </span>
                                        <span class="nb-badge nb-badge--sky">Breeze + Spatie</span>
                                    </div>
                                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-nadi-fog">
                                        Monitoring sesi aktif real-time, CRUD akun hotspot, kontrol batas durasi, dan aksi Kick User dengan modal konfirmasi.
                                    </p>
                                </div>

                                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                                    <div class="flex items-center justify-between">
                                        <span class="font-mono text-xs font-semibold uppercase tracking-wider text-slate-900 dark:text-nadi-bone">
                                            02 · Captive Portal Pengguna
                                        </span>
                                        <span class="nb-badge nb-badge--acid">Rute Terpisah</span>
                                    </div>
                                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-nadi-fog">
                                        Halaman login voucher hotspot dan status koneksi pribadi (IP, MAC, uptime, sisa masa akses, trafik) terpisah dari autentikasi staf.
                                    </p>
                                </div>

                                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-4 dark:border-white/10 dark:bg-white/[0.03]">
                                    <div class="flex items-center justify-between">
                                        <span class="font-mono text-xs font-semibold uppercase tracking-wider text-slate-900 dark:text-nadi-bone">
                                            03 · Mode Gelap &amp; Siang
                                        </span>
                                        <span class="nb-badge nb-badge--spark">Kelelawar / Elang</span>
                                    </div>
                                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-nadi-fog">
                                        Animasi visual ringan berbasis aset kelelawar (malam) dan elang (siang) dengan dukungan penuh <code class="font-mono">prefers-reduced-motion</code>.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            <footer class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-2 border-t border-slate-900/10 pt-4 text-xs text-slate-500 dark:border-white/10 dark:text-nadi-fog">
                <span>Nadi Bayang · Proyek Praktik Kolaborasi XI TKJ &amp; RPL</span>
                <span class="font-mono">Gateway Contract: App\Services\Hotspot\Contracts\HotspotGateway</span>
            </footer>
        </div>

        @livewireScripts
    </body>
</html>
