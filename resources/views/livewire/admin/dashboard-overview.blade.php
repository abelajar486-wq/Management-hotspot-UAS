@php
    use App\Support\Format;
    use Carbon\Carbon;
@endphp

<div @if($autoRefresh) wire:poll.10s @endif class="space-y-6">
    <x-nadi.mock-banner :summary="$summary" />

    @if($statusNotice)
        <div class="nb-alert nb-alert--info justify-between items-center">
            <span class="text-xs sm:text-sm">{{ $statusNotice }}</span>
            <button type="button" wire:click="$set('statusNotice', null)" class="font-mono text-xs underline">Tutup</button>
        </div>
    @endif

    {{-- Bar Aksi Ringkasan --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="nb-tag">
                Sinkronisasi: {{ Carbon::parse($summary['synced_at'])->format('H:i:s') }}
            </span>
            <span class="nb-badge {{ $summary['is_mock'] ? 'nb-badge--amber' : ($summary['is_configured'] ? 'nb-badge--acid' : 'nb-badge--spark') }}">
                Status: {{ strtoupper($summary['gateway_status']) }}
            </span>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                wire:click="toggleAutoRefresh"
                class="nb-btn nb-btn--sm {{ $autoRefresh ? 'nb-btn--primary' : 'nb-btn--ghost' }}"
            >
                <span class="nb-dot {{ $autoRefresh ? 'bg-nadi-ink animate-ping' : 'bg-slate-400' }}"></span>
                <span>{{ $autoRefresh ? 'Auto-Poll 10d: Aktif' : 'Auto-Poll: Mati' }}</span>
            </button>

            <button type="button" wire:click="refreshState" class="nb-btn nb-btn--ghost nb-btn--sm">
                <span wire:loading.remove wire:target="refreshState">Segarkan State</span>
                <span wire:loading wire:target="refreshState">Memuat...</span>
            </button>
        </div>
    </div>

    {{-- Kartu Metrik Utama --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="nb-panel nb-panel--accent p-5">
            <div class="flex items-center justify-between">
                <span class="nb-label !mb-0">Pengguna Aktif</span>
                <span class="nb-badge {{ $summary['is_mock'] ? 'nb-badge--amber' : 'nb-badge--acid' }}">
                    {{ $summary['is_mock'] ? 'Mock State' : 'API Live' }}
                </span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="nb-stat-value">{{ $summary['active_sessions_count'] }}</span>
                <span class="text-xs text-slate-500 dark:text-nadi-fog">sesi terhubung</span>
            </div>
            <p class="mt-2 text-xs text-slate-500 dark:text-nadi-fog">
                Pantau IP, MAC, uptime, dan putus sesi melalui menu Sesi Aktif.
            </p>
        </div>

        <div class="nb-panel p-5">
            <div class="flex items-center justify-between">
                <span class="nb-label !mb-0">Total Akun Hotspot</span>
                <span class="nb-badge nb-badge--sky">Database Lokal</span>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="nb-stat-value">{{ $summary['total_accounts_count'] }}</span>
                <span class="text-xs text-slate-500 dark:text-nadi-fog">akun terdaftar</span>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5 text-[11px] font-mono">
                <span class="text-nadi-moss dark:text-nadi-acid">{{ $summary['active_accounts_count'] }} aktif</span>
                <span>·</span>
                <span class="text-amber-600 dark:text-nadi-amber">{{ $summary['expiring_accounts_count'] }} hampir habis</span>
                <span>·</span>
                <span class="text-rose-600 dark:text-nadi-spark">{{ $summary['expired_accounts_count'] }} lewat</span>
            </div>
        </div>

        <div class="nb-panel p-5">
            <div class="flex items-center justify-between">
                <span class="nb-label !mb-0">Trafik Unduh / Unggah</span>
                <span class="nb-badge nb-badge--muted">RX / TX</span>
            </div>
            <div class="mt-3 space-y-1">
                <div class="font-display text-2xl leading-none text-slate-900 dark:text-nadi-bone">
                    ↓ {{ Format::bytes($summary['rx_bytes_total']) }}
                </div>
                <div class="font-mono text-xs text-slate-600 dark:text-nadi-fog">
                    ↑ {{ Format::bytes($summary['tx_bytes_total']) }} · Laju {{ Format::rate($summary['rx_rate_bps']) }}
                </div>
            </div>
        </div>

        <div class="nb-panel p-5">
            <div class="flex items-center justify-between">
                <span class="nb-label !mb-0">Status Gateway</span>
                <span class="nb-badge {{ $summary['is_configured'] ? 'nb-badge--acid' : 'nb-badge--spark' }}">
                    {{ strtoupper($summary['driver']) }}
                </span>
            </div>
            <div class="mt-3 font-display text-2xl uppercase leading-none text-slate-900 dark:text-nadi-bone">
                {{ $summary['is_mock'] ? 'Siap Integrasi' : ($summary['is_configured'] ? 'Terkonfigurasi' : 'Belum Diatur') }}
            </div>
            <p class="mt-2 text-xs text-slate-500 dark:text-nadi-fog line-clamp-2">
                {{ $summary['gateway_message'] }}
            </p>
        </div>
    </div>

    {{-- Baris Kedua: Pratinjau Sesi & Akun Hampir Habis --}}
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="nb-panel p-5 sm:p-6 lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <div class="nb-kicker">Denyut Koneksi Terbaru</div>
                    <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-1">
                        Sesi Aktif {{ $summary['is_mock'] ? '(Simulasi UI)' : '' }}
                    </h2>
                </div>
                <a href="{{ route('admin.sessions') }}" class="nb-btn nb-btn--ghost nb-btn--sm">
                    Kelola Semua Sesi →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="nb-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>IP / MAC</th>
                            <th>Uptime</th>
                            <th>Unduh / Unggah</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSessions as $session)
                            <tr wire:key="dash-session-{{ $session['session_id'] }}">
                                <td>
                                    <div class="font-semibold text-slate-900 dark:text-nadi-bone">{{ $session['username'] }}</div>
                                    <div class="font-mono text-[11px] text-slate-500 dark:text-nadi-fog">{{ $session['profile'] }}</div>
                                </td>
                                <td class="font-mono text-xs">
                                    <div>{{ $session['ip_address'] }}</div>
                                    <div class="text-slate-400 dark:text-nadi-fog/80">{{ $session['mac_address'] }}</div>
                                </td>
                                <td class="font-mono text-xs">
                                    <div>{{ Format::uptime($session['uptime_seconds']) }}</div>
                                    <div class="text-slate-400">
                                        Sisa: {{ $session['remaining_seconds'] !== null ? Format::uptime($session['remaining_seconds']) : 'Tanpa batas' }}
                                    </div>
                                </td>
                                <td class="font-mono text-xs">
                                    <div>↓ {{ Format::bytes($session['rx_bytes']) }}</div>
                                    <div class="text-slate-400">↑ {{ Format::bytes($session['tx_bytes']) }}</div>
                                </td>
                                <td>
                                    <span class="nb-badge {{ $session['status'] === 'online' ? 'nb-badge--acid' : 'nb-badge--amber' }}">
                                        {{ strtoupper($session['status']) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-sm text-slate-500 dark:text-nadi-fog">
                                    Belum ada sesi aktif yang dilaporkan oleh driver <strong>{{ $summary['driver'] }}</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6 lg:col-span-4">
            <div class="nb-panel p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <div class="nb-kicker">Masa Akses</div>
                        <h2 class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-1">
                            Perlu Perhatian
                        </h2>
                    </div>
                    <a href="{{ route('admin.accounts') }}" class="nb-link text-xs">Lihat akun</a>
                </div>

                <div class="space-y-3">
                    @forelse($expiringAccounts as $account)
                        <div wire:key="exp-acc-{{ $account->id }}" class="rounded-xl border border-slate-900/10 bg-white/60 p-3 dark:border-white/10 dark:bg-white/[0.03]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-sm text-slate-900 dark:text-nadi-bone">{{ $account->username }}</span>
                                <span class="nb-badge nb-badge--{{ $account->statusBadgeVariant() }}">
                                    {{ $account->statusLabel() }}
                                </span>
                            </div>
                            <div class="mt-1 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                                Profil: {{ $account->profile }} · Batas: {{ Format::timeLimit($account->time_limit_minutes) }}
                            </div>
                            <div class="mt-0.5 font-mono text-[11px] text-slate-400">
                                Berlaku s/d: {{ Format::dateTime($account->expires_at) }}
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-nadi-fog">
                            Tidak ada akun aktif yang mendekati batas kedaluwarsa saat ini.
                        </p>
                    @endforelse
                </div>
            </div>

            {{-- Struktur State Siap API --}}
            <div class="nb-panel p-5 sm:p-6">
                <div class="nb-kicker">Kontrak Integrasi</div>
                <h3 class="font-display text-xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-1">
                    Titik Sambung MikroTik API
                </h3>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-nadi-fog">
                    Ubah <code class="font-mono">HOTSPOT_DRIVER=mikrotik</code> pada environment server setelah melengkapi metode di:
                </p>
                <div class="mt-3 rounded-xl border border-slate-900/10 bg-slate-900/5 p-3 font-mono text-[11px] text-slate-700 dark:border-white/10 dark:bg-black/30 dark:text-nadi-acid">
                    app/Services/Hotspot/MikrotikHotspotGateway.php
                </div>
            </div>
        </div>
    </div>
</div>
