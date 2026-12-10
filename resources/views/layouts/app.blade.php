<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <x-nadi.head-assets :title="$title ?? 'Panel Administrator'" />
    </head>
    <body class="min-h-screen font-sans antialiased selection:bg-nadi-acid selection:text-nadi-ink" x-data="{ sidebarOpen: false, photoModalOpen: false }">
        <x-nadi.animal-stage />

        <div class="relative z-10 flex min-h-screen">
            {{-- Backdrop mobile sidebar --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-nadi-ink/70 backdrop-blur-sm lg:hidden"
            ></div>

            {{-- Sidebar Administrator --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed inset-y-0 left-0 z-40 flex w-72 shrink-0 flex-col border-r border-slate-900/10 bg-nadi-bone/95 px-4 py-5 backdrop-blur-xl transition-transform duration-200 dark:border-white/10 dark:bg-nadi-coal/95 lg:static"
            >
                <div class="flex items-center justify-between px-2">
                    <a href="{{ route('dashboard') }}" class="focus:outline-none">
                        <x-nadi.brand subtitle="Admin Console" />
                    </a>
                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="nb-icon-btn lg:hidden"
                        aria-label="Tutup menu"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 6 6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="mt-6 px-2">
                    <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3 dark:border-white/10 dark:bg-white/[0.04]">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[10px] uppercase tracking-[0.16em] text-slate-500 dark:text-nadi-fog">Driver Aktif</span>
                            <span class="nb-badge {{ config('hotspot.driver', 'mock') === 'mock' ? 'nb-badge--amber' : 'nb-badge--acid' }}">
                                {{ strtoupper(config('hotspot.driver', 'mock')) }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-600 dark:text-nadi-fog">
                            {{ config('hotspot.driver', 'mock') === 'mock' ? 'Mode pratinjau UI aktif' : 'Mode integrasi MikroTik' }}
                        </p>
                    </div>
                </div>

                <nav class="mt-6 flex-1 space-y-1.5 overflow-y-auto px-1">
                    <p class="px-3 pb-1 font-mono text-[10px] uppercase tracking-[0.2em] text-slate-400 dark:text-nadi-fog/70">
                        Monitoring & Kontrol
                    </p>

                    <a
                        href="{{ route('dashboard') }}"
                        class="nb-sidebar-link {{ request()->routeIs('dashboard') ? 'nb-sidebar-link--active' : '' }}"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>
                        </svg>
                        <span>Dashboard Ringkasan</span>
                    </a>

                    @if(Route::has('admin.sessions'))
                        <a
                            href="{{ route('admin.sessions') }}"
                            class="nb-sidebar-link {{ request()->routeIs('admin.sessions') ? 'nb-sidebar-link--active' : '' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2 12h4l3-7 4 14 3-7h6"/>
                            </svg>
                            <span>Sesi Aktif &amp; Kick</span>
                        </a>
                    @endif

                    @if(Route::has('admin.accounts'))
                        <a
                            href="{{ route('admin.accounts') }}"
                            class="nb-sidebar-link {{ request()->routeIs('admin.accounts') ? 'nb-sidebar-link--active' : '' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                            <span>Akun &amp; Durasi Hotspot</span>
                        </a>
                    @endif

                    @if(Route::has('admin.access') && auth()->user()?->can('hotspot.access.manage'))
                        <a
                            href="{{ route('admin.access') }}"
                            class="nb-sidebar-link {{ request()->routeIs('admin.access') ? 'nb-sidebar-link--active' : '' }}"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>
                            </svg>
                            <span>Role &amp; Hak Akses</span>
                        </a>

                        @if(Route::has('admin.users'))
                            <a
                                href="{{ route('admin.users') }}"
                                class="nb-sidebar-link {{ request()->routeIs('admin.users') ? 'nb-sidebar-link--active' : '' }}"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                <span>Manajemen Pengguna</span>
                            </a>
                        @endif
                    @endif

                    <div class="pt-4">
                        <p class="px-3 pb-1 font-mono text-[10px] uppercase tracking-[0.2em] text-slate-400 dark:text-nadi-fog/70">
                            Jalur Terpisah
                        </p>
                        @if(Route::has('portal.login'))
                            <a
                                href="{{ route('portal.login') }}"
                                target="_blank"
                                rel="noopener"
                                class="nb-sidebar-link"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M5 12.55a11 11 0 0 1 14.08 0M1.42 9a16 16 0 0 1 21.16 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/>
                                </svg>
                                <span>Pratinjau Captive Portal</span>
                            </a>
                        @endif
                    </div>
                </nav>

                {{-- Footer user info --}}
                <div class="mt-4 border-t border-slate-900/10 pt-4 dark:border-white/10">
                    <div class="flex items-center gap-3 px-2">
                        <div class="nb-avatar relative group cursor-pointer" @click="photoModalOpen = true" role="button" tabindex="0" aria-label="Lihat foto profil">
                            @if (Auth::user()->profile_photo_path)
                                <img
                                    src="{{ asset('storage/' . Auth::user()->profile_photo_path) }}"
                                    alt="Foto Profil"
                                    class="h-9 w-9 rounded-full object-cover"
                                >
                            @else
                                {{ strtoupper(substr(Auth::user()->name ?? 'NB', 0, 2)) }}
                            @endif
                            <div class="absolute -bottom-1 -right-1 h-3 w-3 rounded-full border-2 border-nadi-bone bg-nadi-acid"></div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-slate-900 dark:text-nadi-bone">
                                {{ Auth::user()->name }}
                            </div>
                            <div class="flex flex-wrap gap-1 mt-0.5">
                                @foreach(Auth::user()->getRoleNames() as $roleName)
                                    <span class="nb-badge nb-badge--acid !px-1.5 !py-0.5 !text-[9px]">
                                        {{ $roleName }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 px-1">
                        <a href="{{ route('profile.edit') }}" class="nb-btn nb-btn--ghost nb-btn--sm">
                            Profil
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nb-btn nb-btn--soft nb-btn--sm w-full">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Main Content Area --}}
            <div class="flex min-w-0 flex-1 flex-col">
                <header class="sticky top-0 z-20 border-b border-slate-900/10 bg-nadi-bone/80 px-4 py-3 backdrop-blur-md sm:px-6 lg:px-8 dark:border-white/10 dark:bg-nadi-ink/80">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                @click="sidebarOpen = true"
                                class="nb-icon-btn lg:hidden"
                                aria-label="Buka menu navigasi"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 6h16M4 12h16M4 18h16"/>
                                </svg>
                            </button>

                            <div>
                                @isset($header)
                                    {{ $header }}
                                @else
                                    <div class="nb-kicker">Panel Pengelola Hotspot</div>
                                @endisset
                            </div>
                        </div>

                        <div class="flex items-center gap-2 sm:gap-3">
                            @unless(request()->routeIs('dashboard'))
                                <a href="{{ route('dashboard') }}" class="nb-btn nb-btn--ghost nb-btn--sm">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M19 12H5m7-7-7 7 7 7"/>
                                    </svg>
                                    <span>Kembali ke Dashboard</span>
                                </a>
                            @endunless
                            <x-nadi.theme-toggle />
                        </div>
                    </div>
                </header>

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-7xl space-y-6">
                        @if(Auth::user()->hasRole('auditor') && ! Auth::user()->hasAnyRole(['administrator', 'operator']))
                            <div class="nb-alert nb-alert--info">
                                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/>
                                </svg>
                                <div class="text-xs sm:text-sm">
                                    Anda masuk sebagai <strong>Auditor (baca saja)</strong>. Perubahan akun hotspot atau pemutusan sesi memerlukan role <strong>Operator</strong> atau <strong>Administrator</strong>.
                                </div>
                            </div>
                        @endif

                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
