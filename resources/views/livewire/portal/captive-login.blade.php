<div class="space-y-5">
    <div class="nb-portal-card p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="nb-kicker">Gerbang Jaringan Nadi Bayang</span>
            <span class="nb-badge {{ $isMock ? 'nb-badge--amber' : ($isConfigured ? 'nb-badge--acid' : 'nb-badge--spark') }}">
                {{ $isMock ? 'Mode Pratinjau UI' : strtoupper($driver) }}
            </span>
        </div>

        <h1 class="nb-heading mt-3">Login Hotspot</h1>
        <p class="mt-1.5 text-sm text-slate-600 dark:text-nadi-fog">
            Masukkan username dan kata sandi voucher hotspot untuk membuka akses internet.
        </p>

        @if(session('portal_notice'))
            <div class="nb-alert nb-alert--info mt-4 text-xs sm:text-sm">
                <span>{{ session('portal_notice') }}</span>
            </div>
        @endif

        @if($errorMessage)
            <div class="nb-alert nb-alert--error mt-4 text-xs sm:text-sm">
                <span>{{ $errorMessage }}</span>
            </div>
        @endif

        <form wire:submit="authenticate" class="mt-6 space-y-4">
            <div>
                <label for="portal-username" class="nb-label">Username / Kode Voucher</label>
                <input
                    id="portal-username"
                    type="text"
                    wire:model="username"
                    class="nb-input"
                    placeholder="Contoh: bayang-rpl01"
                    autocomplete="username"
                    required
                >
                @error('username') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="portal-password" class="nb-label">Kata Sandi / PIN</label>
                <input
                    id="portal-password"
                    type="password"
                    wire:model="password"
                    class="nb-input"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    required
                >
                @error('password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>

            @if($clientIp || $clientMac)
                <div class="rounded-xl border border-slate-900/10 bg-slate-900/5 px-3.5 py-2.5 font-mono text-[11px] text-slate-600 dark:border-white/10 dark:bg-black/25 dark:text-nadi-fog">
                    @if($clientIp) <div>IP Terdeteksi: {{ $clientIp }}</div> @endif
                    @if($clientMac) <div>MAC Terdeteksi: {{ $clientMac }}</div> @endif
                </div>
            @endif

            <button type="submit" class="nb-btn nb-btn--primary w-full justify-center">
                <span wire:loading.remove wire:target="authenticate">Hubungkan ke Hotspot</span>
                <span wire:loading wire:target="authenticate">Memverifikasi...</span>
            </button>

            <div class="pt-1 text-center">
                <a href="{{ route('dashboard') }}" class="nb-btn nb-btn--ghost nb-btn--sm w-full justify-center">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5m7-7-7 7 7 7"/>
                    </svg>
                    <span>Kembali ke Dashboard</span>
                </a>
            </div>
        </form>
    </div>

    @if($isMock)
        <div class="nb-panel p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="nb-label !mb-0">Kredensial Simulasi UI (Non-MikroTik)</span>
                <span class="nb-badge nb-badge--muted">Testing</span>
            </div>
            <p class="mt-1 text-xs text-slate-600 dark:text-nadi-fog">
                Klik tombol di bawah untuk mengisi akun contoh dari database lokal:
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" wire:click="fillDemo('bayang-rpl01', 'nadi1234')" class="nb-btn nb-btn--ghost nb-btn--sm">
                    Aktif: bayang-rpl01
                </button>
                <button type="button" wire:click="fillDemo('voucher-lewat', 'lewat00')" class="nb-btn nb-btn--soft nb-btn--sm">
                    Uji Kedaluwarsa: voucher-lewat
                </button>
            </div>
        </div>
    @endif
</div>
