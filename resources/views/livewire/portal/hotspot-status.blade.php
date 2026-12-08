@php
    use App\Support\Format;
    use Carbon\Carbon;
@endphp

<div wire:poll.10s="refreshStatus" class="space-y-5">
    @if($sessionData)
        <div class="nb-portal-card p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="inline-flex items-center gap-2">
                    <span class="nb-badge nb-badge--acid">
                        <span class="nb-dot bg-nadi-moss dark:bg-nadi-acid animate-pulse"></span>
                        Terhubung
                    </span>
                    <span class="nb-badge {{ $isMock ? 'nb-badge--amber' : 'nb-badge--sky' }}">
                        {{ $isMock ? 'Mode Pratinjau UI' : strtoupper($driver) }}
                    </span>
                </div>

                <button type="button" wire:click="refreshStatus" class="nb-btn nb-btn--ghost nb-btn--sm">
                    Segarkan
                </button>
            </div>

            <h1 class="nb-heading mt-4">{{ $sessionData['username'] }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-nadi-fog">
                Profil layanan: <span class="font-mono font-semibold text-slate-900 dark:text-nadi-bone">{{ $sessionData['profile'] }}</span>
            </p>

            {{-- Detail Koneksi dari Sistem (tanpa mengarang model perangkat) --}}
            <dl class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                    <dt class="nb-label">IP Address</dt>
                    <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">
                        {{ $sessionData['ip_address'] ?? '—' }}
                    </dd>
                </div>

                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                    <dt class="nb-label">MAC Address</dt>
                    <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">
                        {{ $sessionData['mac_address'] ?? '—' }}
                    </dd>
                </div>

                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                    <dt class="nb-label">Uptime Berjalan</dt>
                    <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">
                        {{ Format::uptime($sessionData['uptime_seconds'] ?? null) }}
                    </dd>
                    <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                        Login: {{ isset($sessionData['login_at']) ? Format::dateTime(Carbon::parse($sessionData['login_at'])) : '—' }}
                    </div>
                </div>

                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                    <dt class="nb-label">Sisa Durasi Akses</dt>
                    <dd class="font-mono text-sm font-semibold text-nadi-moss dark:text-nadi-acid">
                        {{ ($sessionData['remaining_seconds'] ?? null) !== null ? Format::uptime($sessionData['remaining_seconds']) : 'Tanpa batas' }}
                    </dd>
                    @if(!empty($sessionData['expires_at']))
                        <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                            s/d {{ Format::dateTime(Carbon::parse($sessionData['expires_at'])) }}
                        </div>
                    @endif
                </div>

                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                    <dt class="nb-label">Download (RX)</dt>
                    <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">
                        {{ Format::bytes($sessionData['rx_bytes'] ?? null) }}
                    </dd>
                    <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                        Kecepatan: {{ Format::rate($sessionData['rx_rate_bps'] ?? null) }}
                    </div>
                </div>

                <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                    <dt class="nb-label">Upload (TX)</dt>
                    <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">
                        {{ Format::bytes($sessionData['tx_bytes'] ?? null) }}
                    </dd>
                    <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                        Kecepatan: {{ Format::rate($sessionData['tx_rate_bps'] ?? null) }}
                    </div>
                </div>
            </dl>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-900/10 pt-5 dark:border-white/10">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="nb-btn nb-btn--ghost nb-btn--sm">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 12H5m7-7-7 7 7 7"/>
                        </svg>
                        <span>Kembali ke Dashboard</span>
                    </a>
                    @if($linkOrig)
                        <a href="{{ $linkOrig }}" class="nb-btn nb-btn--soft nb-btn--sm">
                            Lanjutkan ke Tujuan →
                        </a>
                    @endif
                </div>

                <button type="button" wire:click="disconnect" class="nb-btn nb-btn--danger">
                    <span wire:loading.remove wire:target="disconnect">Putuskan Koneksi</span>
                    <span wire:loading wire:target="disconnect">Memutus...</span>
                </button>
            </div>

            <div class="mt-3 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                ID Sesi: {{ $sessionData['session_id'] }}
            </div>
        </div>
    @endif
</div>
