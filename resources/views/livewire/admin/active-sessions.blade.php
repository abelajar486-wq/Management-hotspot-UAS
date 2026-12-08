@php
    use App\Support\Format;
    use Carbon\Carbon;
@endphp

<div @if($autoRefresh) wire:poll.5s @endif class="space-y-6">
    <x-slot name="header">
        <div>
            <div class="nb-kicker">Pemantauan Real-Time</div>
            <h1 class="nb-heading mt-1">Sesi Aktif &amp; Pemutusan Koneksi</h1>
        </div>
    </x-slot>

    <x-nadi.mock-banner :summary="$summary" />

    @if($flashMessage)
        <div class="nb-alert nb-alert--{{ $flashVariant }} items-center justify-between">
            <span class="text-xs sm:text-sm">{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="font-mono text-xs underline">Tutup</button>
        </div>
    @endif

    {{-- Kontrol Pencarian & Filter --}}
    <div class="nb-panel p-4 sm:p-5">
        <div class="grid gap-3 md:grid-cols-12 md:items-end">
            <div class="md:col-span-5">
                <label for="session-search" class="nb-label">Cari Sesi (Username / IP / MAC)</label>
                <input
                    id="session-search"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Ketik username, 10.50.x.x, atau MAC..."
                    class="nb-input"
                >
            </div>

            <div class="md:col-span-2">
                <label for="session-status-filter" class="nb-label">Status</label>
                <select id="session-status-filter" wire:model.live="statusFilter" class="nb-select">
                    <option value="all">Semua Status</option>
                    <option value="online">Online</option>
                    <option value="idle">Idle</option>
                    <option value="throttled">Throttled</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="session-profile-filter" class="nb-label">Profil</label>
                <select id="session-profile-filter" wire:model.live="profileFilter" class="nb-select">
                    <option value="all">Semua Profil</option>
                    @foreach($profiles as $profile)
                        <option value="{{ $profile }}">{{ $profile }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2 md:col-span-3 md:justify-end">
                <button
                    type="button"
                    wire:click="toggleAutoRefresh"
                    class="nb-btn nb-btn--sm {{ $autoRefresh ? 'nb-btn--primary' : 'nb-btn--ghost' }}"
                >
                    {{ $autoRefresh ? 'Poll 5d: ON' : 'Poll: OFF' }}
                </button>

                @if($summary['is_mock'] && auth()->user()?->can('hotspot.sessions.kick'))
                    <button
                        type="button"
                        wire:click="resetMockSimulation"
                        class="nb-btn nb-btn--soft nb-btn--sm"
                        title="Muat ulang daftar sesi simulasi"
                    >
                        Reset Simulasi
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Tabel Sesi Aktif --}}
    <div class="nb-panel overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-900/10 px-5 py-3.5 dark:border-white/10">
            <div class="font-mono text-xs uppercase tracking-[0.14em] text-slate-600 dark:text-nadi-fog">
                Menampilkan <strong>{{ count($sessions) }}</strong> dari {{ $totalSessionsCount }} sesi
            </div>
            <div wire:loading class="font-mono text-xs text-nadi-moss dark:text-nadi-acid">
                Menyinkronkan...
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="nb-table">
                <thead>
                    <tr>
                        <th>Pengguna &amp; Profil</th>
                        <th>IP Address</th>
                        <th>MAC Address</th>
                        <th>Waktu Login</th>
                        <th>Uptime &amp; Sisa Waktu</th>
                        <th>Upload / Download</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                        <tr wire:key="active-session-{{ $session['session_id'] }}">
                            <td>
                                <div class="font-semibold text-slate-900 dark:text-nadi-bone">{{ $session['username'] }}</div>
                                <div class="font-mono text-[11px] text-slate-500 dark:text-nadi-fog">{{ $session['profile'] }}</div>
                            </td>
                            <td class="font-mono text-xs">{{ $session['ip_address'] }}</td>
                            <td class="font-mono text-xs text-slate-500 dark:text-nadi-fog">{{ $session['mac_address'] }}</td>
                            <td class="font-mono text-xs whitespace-nowrap">
                                {{ Format::dateTime(Carbon::parse($session['login_at'])) }}
                            </td>
                            <td class="font-mono text-xs">
                                <div class="text-slate-900 dark:text-nadi-bone">{{ Format::uptime($session['uptime_seconds']) }}</div>
                                <div class="text-slate-500 dark:text-nadi-fog">
                                    Sisa: {{ $session['remaining_seconds'] !== null ? Format::uptime($session['remaining_seconds']) : 'Tanpa batas' }}
                                </div>
                            </td>
                            <td class="font-mono text-xs">
                                <div>↓ {{ Format::bytes($session['rx_bytes']) }} <span class="text-slate-400">({{ Format::rate($session['rx_rate_bps']) }})</span></div>
                                <div>↑ {{ Format::bytes($session['tx_bytes']) }} <span class="text-slate-400">({{ Format::rate($session['tx_rate_bps']) }})</span></div>
                            </td>
                            <td>
                                <div class="flex flex-col items-start gap-1">
                                    <span class="nb-badge {{ $session['status'] === 'online' ? 'nb-badge--acid' : ($session['status'] === 'throttled' ? 'nb-badge--spark' : 'nb-badge--amber') }}">
                                        {{ strtoupper($session['status']) }}
                                    </span>
                                    <span class="font-mono text-[10px] uppercase text-slate-400">
                                        sumber: {{ $session['source'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-right">
                                @can('hotspot.sessions.kick')
                                    <button
                                        type="button"
                                        wire:click="promptKick('{{ $session['session_id'] }}', '{{ $session['username'] }}', '{{ $session['ip_address'] }}')"
                                        class="nb-btn nb-btn--danger nb-btn--sm"
                                    >
                                        Kick User
                                    </button>
                                @else
                                    <span class="font-mono text-[11px] text-slate-400">Baca saja</span>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-sm text-slate-500 dark:text-nadi-fog">
                                Tidak ada sesi aktif yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Konfirmasi Kick User --}}
    @if($confirmingSessionId !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="kick-modal-title">
            <div wire:click="cancelKick" class="nb-modal-backdrop"></div>
            <div class="nb-modal p-6">
                <span class="nb-badge nb-badge--spark">Konfirmasi Pemutusan Sesi</span>
                <h2 id="kick-modal-title" class="font-display text-2xl uppercase tracking-wide text-slate-900 dark:text-nadi-bone mt-3">
                    Putus Koneksi {{ $confirmingUsername }}?
                </h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-nadi-fog">
                    Sesi aktif dengan IP <code class="font-mono font-semibold">{{ $confirmingIp }}</code> akan segera diputus dari jaringan hotspot. Pengguna harus login ulang jika akunnya masih aktif.
                </p>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button type="button" wire:click="cancelKick" class="nb-btn nb-btn--ghost">
                        Batal
                    </button>
                    <button type="button" wire:click="confirmKick" class="nb-btn nb-btn--danger">
                        <span wire:loading.remove wire:target="confirmKick">Ya, Putus Koneksi</span>
                        <span wire:loading wire:target="confirmKick">Memutus...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
